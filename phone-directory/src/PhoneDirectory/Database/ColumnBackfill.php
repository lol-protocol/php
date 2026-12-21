<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\DatabaseConstants;
use PhoneDirectory\Exception\DatabaseException;

/**
 * Filling a column that a migration added as NOT NULL, row by row in one transaction, for EntityPDODatabase.
 */
trait ColumnBackfill
{
    protected function executeWithBackfill(string $selectQuery, string $updateStmt, callable $backfillValuesFn): void
    {
        $this->ensureConnection();

        $result = $this->connection()->query($selectQuery);
        if ($result === false) {
            throw new DatabaseException(sprintf(
                DatabaseConstants::SQL_BACKFILL_NOT_NULL_ERROR,
                $this->getTableName(),
                implode(', ', $this->connection()->errorInfo())
            ));
        }

        $rows = $result->fetchAll(\PDO::FETCH_ASSOC);
        if ($rows === []) {
            return;
        }

        $stmt = $this->connection()->prepare($updateStmt);
        $this->connection()->beginTransaction();
        try {
            foreach ($rows as $row) {
                $stmt->execute($backfillValuesFn($row));
            }
            $this->connection()->commit();
        } catch (\Throwable $e) {
            try {
                $this->connection()->rollBack();
            } catch (\Throwable $rollbackError) {
                // Log but do not suppress original error
            }
            throw new DatabaseException(sprintf(DatabaseConstants::ERROR_BACKFILL_TRANSACTION_FAILED, $e->getMessage()), 0, $e);
        }
    }
}
