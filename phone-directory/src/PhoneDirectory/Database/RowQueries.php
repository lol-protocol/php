<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\DatabaseConstants;
use PhoneDirectory\Exception\DatabaseException;

/**
 * Las consultas de una fila o de todas, para EntityPDODatabase: buscar por id o teléfono, listar, borrar, contar y vaciar.
 *
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 * @template TEntity of object
 */
trait RowQueries
{
    /** @return Row|null */
    protected function findOneById(int $id): ?array
    {
        $sql = sprintf(DatabaseConstants::QUERY_LIMIT_ONE_BY_ID, $this->getTableName());
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute([':id' => $id]);

        return RowValues::fetched($stmt->fetch(\PDO::FETCH_ASSOC));
    }

    /**
     * The entity with that phone number, or null. Public through the two PDO databases' interfaces.
     *
     * @return TEntity|null
     */
    public function findByPhone(string $phone): ?object
    {
        if (!$this->privacy->hidesLiving()) {
            $row = $this->findOneByPhone($phone);

            return $row ? $this->rowToEntity($row) : null;
        }

        // A number is reused from one edition to the next: the first row may be hidden and a later one shown.
        return $this->queryShown('phone_number = :phone', [':phone' => $phone], 'id')[0] ?? null;
    }

    /** @return Row|null */
    protected function findOneByPhone(string $phone): ?array
    {
        $sql = 'SELECT * FROM ' . $this->getTableName() . ' WHERE phone_number = :phone ORDER BY id LIMIT 1';
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute([':phone' => $phone]);

        return RowValues::fetched($stmt->fetch(\PDO::FETCH_ASSOC));
    }

    /**
     * @deprecated since 2026-12: nothing calls it; the finders go through queryShown(), and this one returns every
     * row without the privacy filter, so a new reader should not use it.
     *
     * @param SqlParams $params
     * @return list<TEntity>
     */
    protected function findMany(string $condition, array $params, string $orderBy = 'id'): array
    {
        $sql = 'SELECT * FROM ' . $this->getTableName() . ' WHERE ' . $condition . ' ORDER BY ' . $orderBy;
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'rowToEntity'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /**
     * @deprecated since 2026-12: nothing calls it; getAll() goes through queryShown(), and this one returns every
     * row without the privacy filter, so a new reader should not use it.
     *
     * @return list<TEntity>
     */
    protected function getAllOrdered(string $orderBy = 'id'): array
    {
        $sql = sprintf(DatabaseConstants::QUERY_GET_ALL, $this->getTableName(), $orderBy);
        $stmt = $this->connection()->query($sql) ?: throw new DatabaseException('Could not read the rows of ' . $this->getTableName());

        return array_map([$this, 'rowToEntity'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    protected function deleteById(int $id): bool
    {
        return $this->changeRow(sprintf(DatabaseConstants::QUERY_DELETE_BY_ID, $this->getTableName()), [':id' => $id]);
    }

    /**
     * Runs an UPDATE or a DELETE of one row; false when there is no such row.
     *
     * @param SqlParams $params
     */
    protected function changeRow(string $sql, array $params): bool
    {
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    protected function countAll(): int
    {
        $sql = sprintf(DatabaseConstants::QUERY_COUNT, $this->getTableName());
        $stmt = $this->connection()->query($sql) ?: throw new DatabaseException('Could not count the rows of ' . $this->getTableName());
        $row = RowValues::fetched($stmt->fetch(\PDO::FETCH_ASSOC));

        return $row === null ? 0 : RowValues::int($row, 'count');
    }

    protected function clearTable(): bool
    {
        $this->connection()->exec('DELETE FROM ' . $this->getTableName());
        return true;
    }
}
