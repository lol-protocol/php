<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\DatabaseConstants;
use PhoneDirectory\Privacy;

/**
 * @template TEntity of object
 * @phpstan-import-type ColumnSpec from \PhoneDirectory\SqlDialect
 * @phpstan-type Row array<string, mixed>
 * @phpstan-type SqlParams array<string, string|int|null>
 */
abstract class EntityPDODatabase extends AbstractPDODatabase
{
    /** @use PagedQueries<TEntity> */
    use PagedQueries;
    use ColumnBackfill;
    /** @use SearchCriteria<TEntity> */
    use SearchCriteria;
    /** @use RowQueries<TEntity> */
    use RowQueries;
    use BatchInserts;
    use EvidenceMarks;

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

    /**
     * The entities matching $where that this reader may see; with $limit, one page of them.
     *
     * @param SqlParams $params
     * @return list<TEntity>
     */
    abstract protected function queryShown(string $where, array $params, string $orderBy, ?int $limit = null, int $offset = 0): array;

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

    public function delete(int $id): bool
    {
        return $this->deleteById($id);
    }

    public function clear(): bool
    {
        return $this->clearTable();
    }

    abstract protected function getTableName(): string;

    /**
     * Columns of the table, as the three lists SqlDialect::ensureTable() takes.
     *
     * @return array{0: array<string, ColumnSpec>, 1: array<string, ColumnSpec>, 2: list<string>}
     */
    abstract protected function tableColumns(): array;

    /** Fills the columns derived from the others in the rows stored before they existed. */
    abstract protected function backfillColumns(): void;

    public function createTable(): void
    {
        [$baseColumns, $addedColumns, $indexedColumns] = $this->tableColumns();
        $this->dialect()->ensureTable($this->getTableName(), $baseColumns, $addedColumns, $indexedColumns);

        $this->connection()->exec(sprintf(DatabaseConstants::MIGRATION_NULL_COUNTRY_CODE, $this->getTableName(), $this->getDefaultCountryCode()));
        $this->backfillColumns();
    }

    /**
     * @param Row $row
     * @return TEntity
     */
    abstract protected function rowToEntity(array $row);

    protected function validateEntityId(int $id): void
    {
        if ($id === 0) {
            throw new \InvalidArgumentException(DatabaseConstants::ERROR_UPDATE_WITHOUT_ID);
        }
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
