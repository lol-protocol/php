<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\DatabaseConstants;
use PhoneDirectory\Exception\DatabaseException;

/**
 * Filling a column that a migration added as NOT NULL, row by row in one transaction, for EntityPDODatabase.
 */
trait ColumnBackfill
{
    use Transactions;

    protected function executeWithBackfill(string $selectQuery, string $updateStmt, callable $backfillValuesFn): void
    {
        $result = $this->connection()->query($selectQuery);
        if ($result === false) {
            throw new DatabaseException(sprintf(
                DatabaseConstants::ERROR_BACKFILL_QUERY_FAILED,
                $this->getTableName(),
                implode(', ', $this->connection()->errorInfo())
            ));
        }

        $rows = $result->fetchAll(\PDO::FETCH_ASSOC);
        if ($rows === []) {
            return;
        }

        $stmt = $this->connection()->prepare($updateStmt);
        $this->inTransaction(function () use ($rows, $stmt, $backfillValuesFn): void {
            foreach ($rows as $row) {
                $stmt->execute($backfillValuesFn($row));
            }
        }, DatabaseConstants::ERROR_BACKFILL_TRANSACTION_FAILED);
    }
}
