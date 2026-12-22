<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\DatabaseConstants;
use PhoneDirectory\Exception\DatabaseException;

/**
 * Insertar varias filas en una transacción, y comprobar el id que devuelve la base, para EntityPDODatabase.
 */
trait BatchInserts
{
    /**
     * Insert one row and return the id the database gave it.
     *
     * @param array<string, mixed> $params
     */
    protected function insertRow(string $sql, array $params): int
    {
        $this->connection()->prepare($sql)->execute($params);

        return $this->validateInsertId($this->connection()->lastInsertId());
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
        $count = 0;
        $stmt = $this->connection()->prepare($sql);
        $this->connection()->beginTransaction();

        try {
            foreach ($entities as $entity) {
                if (!$typeGuard($entity)) {
                    continue;
                }
                $stmt->execute($paramMapperFn($entity));
                $count++;
            }
            $this->connection()->commit();
        } catch (\Throwable $e) {
            try {
                $this->connection()->rollBack();
            } catch (\Throwable $rollbackError) {
                // Log but do not suppress original error
            }
            throw new DatabaseException(sprintf(DatabaseConstants::ERROR_BATCH_INSERT_FAILED, $e->getMessage()), 0, $e);
        }

        return $count;
    }

    /** @param string|false $id What PDO::lastInsertId() returned; false, '' and '0' all mean "no id". */
    protected function validateInsertId($id): int
    {
        if (!$id) {
            throw new DatabaseException(DatabaseConstants::ERROR_NO_LAST_INSERT_ID);
        }
        return (int) $id;
    }
}
