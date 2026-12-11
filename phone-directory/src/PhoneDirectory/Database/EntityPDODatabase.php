<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\DatabaseConstants;
use PhoneDirectory\Exception\DatabaseException;
use PhoneDirectory\Privacy;

/**
 * @template TEntity of object
 * @phpstan-type Row array<string, mixed>
 * @phpstan-type SqlParams array<string, string|int|null>
 */
abstract class EntityPDODatabase extends AbstractPDODatabase
{
    /** Longest evidence text for a mark (a death, a publishable business): where it is, not a copy of it. */
    protected const MAX_EVIDENCE_LENGTH = 1000;

    protected readonly Privacy $privacy;

    /**
     * @param Privacy|null $privacy who is asking: by default a visitor, who gets nothing that may be a
     *        living person (see Privacy). Pass Privacy::forOwner() to read everything that is stored.
     */
    public function __construct(string $dsn = 'sqlite::memory:', ?string $username = null, ?string $password = null, ?Privacy $privacy = null)
    {
        parent::__construct($dsn, $username, $password);
        $this->privacy = $privacy ?? Privacy::forVisitors();
    }

    public function getPrivacy(): Privacy
    {
        return $this->privacy;
    }

    /** @return list<TEntity> */
    abstract public function getAll(?int $limit = null, int $offset = 0): array;

    /**
     * How many entries this reader can see: everything stored for the owner, only what may be shown for a
     * visitor (counting the hidden ones too would tell a visitor how many recent entries there are).
     */
    public function count(): int
    {
        return $this->privacy->hidesLiving() ? count($this->getAll()) : $this->countAll();
    }

    public function clear(): bool
    {
        return $this->clearTable();
    }

    /** @throws \LogicException If this database was opened for visitors */
    protected function requireOwner(string $action): void
    {
        if ($this->privacy->hidesLiving()) {
            throw new \LogicException("A database opened for visitors cannot {$action}: open it with Privacy::forOwner()");
        }
    }

    /**
     * The evidence of a mark, trimmed.
     *
     * @throws \InvalidArgumentException If it is empty (with $whenEmpty as the message) or too long
     */
    protected function checkedEvidence(string $evidence, string $whenEmpty): string
    {
        $evidence = trim($evidence);
        if ($evidence === '') {
            throw new \InvalidArgumentException($whenEmpty);
        }
        if (mb_strlen($evidence) > self::MAX_EVIDENCE_LENGTH) {
            throw new \InvalidArgumentException('The evidence is longer than ' . self::MAX_EVIDENCE_LENGTH . ' characters: say where it is, do not copy it');
        }

        return $evidence;
    }

    /**
     * Sets columns of one row, and updated_at. $set maps column => parameter value (null writes NULL).
     *
     * @param array<string, string|int|null> $set
     * @return bool false when there is no such row
     */
    protected function updateColumns(int $id, array $set): bool
    {
        if ($this->findOneById($id) === null) {
            return false;
        }

        $assignments = [];
        $params = [':id' => $id];
        foreach ($set as $column => $value) {
            $assignments[] = "{$column} = :{$column}";
            $params[":{$column}"] = $value;
        }

        $stmt = $this->pdo->prepare('UPDATE ' . $this->getTableName() . ' SET ' . implode(', ', $assignments) . ', updated_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute($params);

        return true;
    }

    abstract protected function getTableName(): string;

    /**
     * Columns of the table, as the three lists SqlDialect::ensureTable() takes.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: list<string>}
     */
    abstract protected function tableColumns(): array;

    /** Fills the columns derived from the others in the rows stored before they existed. */
    abstract protected function backfillColumns(): void;

    public function createTable(): void
    {
        $this->ensureConnection();

        [$baseColumns, $addedColumns, $indexedColumns] = $this->tableColumns();
        $this->dialect->ensureTable($this->getTableName(), $baseColumns, $addedColumns, $indexedColumns);

        $this->pdo->exec(sprintf(DatabaseConstants::MIGRATION_NULL_COUNTRY_CODE, $this->getTableName(), $this->getDefaultCountryCode()));
        $this->backfillColumns();
    }

    /**
     * @param Row $row
     * @return TEntity
     */
    abstract protected function rowToEntity(array $row);

    protected function ensureConnection(): void
    {
        if (!$this->isConnected()) {
            $this->connect();
        }
    }

    /**
     * Insert entities in a single transaction, preparing the statement once and reusing it for
     * every row instead of re-preparing per row. $typeGuard skips entities of the wrong type so
     * the returned count reflects rows actually inserted, not loop iterations.
     *
     * @param array<mixed> $entities
     */
    protected function insertManyWithTransaction(array $entities, string $sql, callable $typeGuard, callable $paramMapperFn): int
    {
        $this->ensureConnection();

        $count = 0;
        $stmt = $this->pdo->prepare($sql);
        $this->pdo->beginTransaction();

        try {
            foreach ($entities as $entity) {
                if (!$typeGuard($entity)) {
                    continue;
                }
                $stmt->execute($paramMapperFn($entity));
                $count++;
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            try {
                $this->pdo->rollBack();
            } catch (\Throwable $rollbackError) {
                // Log but do not suppress original error
            }
            throw new DatabaseException(sprintf(DatabaseConstants::ERROR_BATCH_INSERT_FAILED, $e->getMessage()), 0, $e);
        }

        return $count;
    }

    /** @return Row|null */
    protected function findOneById(int $id): ?array
    {
        $this->ensureConnection();

        $sql = sprintf(DatabaseConstants::QUERY_LIMIT_ONE_BY_ID, $this->getTableName());
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /** @return Row|null */
    protected function findOneByPhone(string $phone): ?array
    {
        $this->ensureConnection();

        $sql = 'SELECT * FROM ' . $this->getTableName() . ' WHERE phone_number = :phone LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':phone' => $phone]);

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * @param SqlParams $params
     * @return list<TEntity>
     */
    protected function findMany(string $condition, array $params, string $orderBy = 'id'): array
    {
        $this->ensureConnection();

        $sql = 'SELECT * FROM ' . $this->getTableName() . ' WHERE ' . $condition . ' ORDER BY ' . $orderBy;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'rowToEntity'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /**
     * One page of the entities that match $where, in $orderBy order (ties broken by id, so pages never overlap or
     * skip a row), as many as the reader may see.
     *
     * $visible turns rows into the entities this reader may see: it can drop rows (Privacy). When $mayDropRows is
     * false it never does, and the page is one SQL LIMIT/OFFSET; when it is true the visible rows are counted from
     * the start in chunks until the page is full, so a page is never short because of what was dropped. With no
     * $limit the result is everything from $offset on.
     *
     * @param SqlParams $params
     * @param callable(list<Row>): list<TEntity> $visible
     * @return list<TEntity>
     * @throws \InvalidArgumentException If $limit is below 1 or $offset is below 0
     */
    protected function fetchPage(string $where, array $params, string $orderBy, ?int $limit, int $offset, bool $mayDropRows, callable $visible): array
    {
        if ($limit !== null && $limit < 1) {
            throw new \InvalidArgumentException("The limit must be at least 1, not {$limit}");
        }
        if ($offset < 0) {
            throw new \InvalidArgumentException("The offset must not be negative, not {$offset}");
        }

        $this->ensureConnection();
        $sql = 'SELECT * FROM ' . $this->getTableName() . " WHERE ({$where}) ORDER BY {$orderBy}, id";

        if ($limit === null) {
            return array_slice($visible($this->selectRows($sql, $params)), $offset);
        }

        if (!$mayDropRows) {
            return $visible($this->selectRows("{$sql} LIMIT {$limit} OFFSET {$offset}", $params));
        }

        $wanted = $offset + $limit;
        $chunk = max($limit * 2, 100);
        $found = [];
        for ($scanned = 0; count($found) < $wanted; $scanned += $chunk) {
            $rows = $this->selectRows("{$sql} LIMIT {$chunk} OFFSET {$scanned}", $params);
            $found = [...$found, ...$visible($rows)];
            if (count($rows) < $chunk) {
                break;
            }
        }

        return array_slice($found, $offset, $limit);
    }

    /**
     * @param SqlParams $params
     * @return list<Row>
     */
    private function selectRows(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** @return list<TEntity> */
    protected function getAllOrdered(string $orderBy = 'id'): array
    {
        $this->ensureConnection();

        $sql = sprintf(DatabaseConstants::QUERY_GET_ALL, $this->getTableName(), $orderBy);
        $stmt = $this->pdo->query($sql);

        return array_map([$this, 'rowToEntity'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    protected function deleteById(int $id): bool
    {
        $this->ensureConnection();

        $sql = sprintf(DatabaseConstants::QUERY_DELETE_BY_ID, $this->getTableName());
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    protected function countAll(): int
    {
        $this->ensureConnection();

        $sql = sprintf(DatabaseConstants::QUERY_COUNT, $this->getTableName());
        $stmt = $this->pdo->query($sql);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return (int) ($row['count'] ?? 0);
    }

    protected function clearTable(): bool
    {
        $this->ensureConnection();

        $this->pdo->exec('DELETE FROM ' . $this->getTableName());
        return true;
    }

    /** @param string|false $id What PDO::lastInsertId() returned; false, '' and '0' all mean "no id". */
    protected function validateInsertId($id): int
    {
        if (!$id) {
            throw new DatabaseException(DatabaseConstants::ERROR_NO_LAST_INSERT_ID);
        }
        return (int) $id;
    }

    /** @param int $id */
    protected function validateEntityId($id): void
    {
        if ($id === 0) {
            throw new \InvalidArgumentException(DatabaseConstants::ERROR_UPDATE_WITHOUT_ID);
        }
    }

    protected function executeWithBackfill(string $selectQuery, string $updateStmt, callable $backfillValuesFn): void
    {
        $this->ensureConnection();

        $result = $this->pdo->query($selectQuery);
        if ($result === false) {
            throw new DatabaseException(sprintf(
                DatabaseConstants::SQL_BACKFILL_NOT_NULL_ERROR,
                $this->getTableName(),
                implode(', ', $this->pdo->errorInfo())
            ));
        }

        $rows = $result->fetchAll(\PDO::FETCH_ASSOC);
        if ($rows === []) {
            return;
        }

        $stmt = $this->pdo->prepare($updateStmt);
        $this->pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                $stmt->execute($backfillValuesFn($row));
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            try {
                $this->pdo->rollBack();
            } catch (\Throwable $rollbackError) {
                // Log but do not suppress original error
            }
            throw new DatabaseException(sprintf(DatabaseConstants::ERROR_BACKFILL_TRANSACTION_FAILED, $e->getMessage()), 0, $e);
        }
    }

    /**
     * Build a parameterized WHERE clause from search criteria, skipping empty ones.
     *
     * $fieldMap maps a criteria key to ['column' => string, 'contains' => bool, 'fold' => bool].
     * 'contains' uses the dialect's substring match instead of equality; 'fold' applies accent/case
     * folding to the value before comparing it against a *_folded column.
     *
     * A key that is not in $fieldMap throws. It used to be ignored, so a typo (['nmae' => 'García']), or
     * the person database's 'name' sent to the juridical one (which calls it 'businessName'), matched
     * nothing and search() quietly returned every row. A value of '' (or null) means "no criterion" and
     * is skipped; '0' is a value like any other.
     *
     * @param array<string, string> $criteria
     * @param array<string, array{column: string, contains?: bool, fold?: bool}> $fieldMap
     * @return array{0: string[], 1: array<string, mixed>} [$whereClauses, $params]
     * @throws \InvalidArgumentException If $criteria has a key that is not in $fieldMap
     */
    protected function buildSearchWhere(array $criteria, array $fieldMap): array
    {
        $unknown = array_diff(array_keys($criteria), array_keys($fieldMap));
        if ($unknown !== []) {
            throw new \InvalidArgumentException(sprintf(
                DatabaseConstants::ERROR_UNKNOWN_SEARCH_CRITERIA,
                implode(', ', $unknown),
                implode(', ', array_keys($fieldMap))
            ));
        }

        $where = [];
        $params = [];

        foreach ($fieldMap as $criteriaKey => $spec) {
            $criterion = $criteria[$criteriaKey] ?? '';
            if ($criterion === '') {
                continue;
            }

            $placeholder = ':' . $criteriaKey;
            $value = ($spec['fold'] ?? false) ? $this->fold($criterion) : $criterion;

            if ($spec['contains'] ?? false) {
                $where[] = $this->dialect->containsCondition($spec['column'], $placeholder);
                $params[$placeholder] = $this->dialect->containsValue($value);
            } else {
                $where[] = $spec['column'] . ' = ' . $placeholder;
                $params[$placeholder] = $value;
            }
        }

        return [$where, $params];
    }

    protected function getDefaultCountryCode(): string
    {
        return DatabaseConstants::DEFAULT_COUNTRY_CODE;
    }

    protected function formatDatetime(\DateTime $date): string
    {
        return $date->format(DatabaseConstants::DATETIME_FORMAT);
    }
}
