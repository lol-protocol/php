<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Exception\DatabaseException;

/** Dos métodos de RowQueries. getAllOrdered() usaba DatabaseConstants::QUERY_GET_ALL, que está en ../DatabaseConstants.php. */
trait RetiradoDeRowQueries
{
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
        $sql = sprintf(\PhoneDirectory\DatabaseConstants::QUERY_GET_ALL, $this->getTableName(), $orderBy);
        $stmt = $this->connection()->query($sql) ?: throw new DatabaseException('Could not read the rows of ' . $this->getTableName());

        return array_map([$this, 'rowToEntity'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }
}
