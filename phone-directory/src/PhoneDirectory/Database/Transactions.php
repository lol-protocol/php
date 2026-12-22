<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Exception\DatabaseException;

/**
 * Running work in one transaction: commit when it ends, roll back and say why when it throws.
 */
trait Transactions
{
    /**
     * @template TResult
     * @param callable(): TResult $work
     * @param string $errorFormat A DatabaseConstants format with one %s, for the message of what went wrong
     * @return TResult
     * @throws DatabaseException If $work throws; the original exception is its previous one
     */
    protected function inTransaction(callable $work, string $errorFormat)
    {
        $this->connection()->beginTransaction();

        try {
            $result = $work();
            $this->connection()->commit();

            return $result;
        } catch (\Throwable $e) {
            try {
                $this->connection()->rollBack();
            } catch (\Throwable $rollbackError) {
                // Log but do not suppress original error
            }
            throw new DatabaseException(sprintf($errorFormat, $e->getMessage()), 0, $e);
        }
    }
}
