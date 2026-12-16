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
}
