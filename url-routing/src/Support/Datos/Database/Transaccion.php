<?php

declare(strict_types=1);

namespace App\Support\Datos\Database;

use App\Support\Datos\Database;

/** Runs work in a transaction, and in a savepoint when it is called inside another one. */
final class Transaccion
{
    /** How many calls are open inside each other right now: names the savepoint of each inner one. */
    private int $profundidad = 0;

    /**
     * Commits if $work returns and rolls everything back if it throws, and the exception goes on. A call inside
     * another one (or inside a transaction somebody opened on the PDO itself) does not begin a second transaction,
     * which both engines refuse; it opens a SAVEPOINT, so only what the inner one did is undone if it throws.
     *
     * @template T
     * @param callable(Database): T $work
     * @return T
     */
    public function correr(\PDO $pdo, Database $db, callable $work): mixed
    {
        $anidada = $pdo->inTransaction();
        $punto = 'sp_' . $this->profundidad;

        if ($anidada) {
            $pdo->exec("SAVEPOINT {$punto}");
        } else {
            $this->empezar($pdo);
        }
        $this->profundidad++;

        try {
            $result = $work($db);
            $this->profundidad--;
            if ($anidada) {
                $pdo->exec("RELEASE SAVEPOINT {$punto}");
            } else {
                $pdo->commit();
            }

            return $result;
        } catch (\Throwable $e) {
            $this->profundidad = max(0, $this->profundidad - 1);
            $this->deshacer($pdo, $anidada, $punto);
            throw $e;
        }
    }

    /**
     * Begins the outer transaction. On SQLite it takes the write turn from the start (BEGIN IMMEDIATE): one that begins
     * by reading and writes later fails at once with «database is locked» if another process wrote in between,
     * busy_timeout or not, and two people buying or sending a form at the same moment are exactly that. Asking first,
     * the second one waits. beginTransaction() comes before so that PDO knows a transaction is open.
     */
    private function empezar(\PDO $pdo): void
    {
        $pdo->beginTransaction();
        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
            return;
        }
        try {
            $pdo->exec('ROLLBACK; BEGIN IMMEDIATE');
        } catch (\PDOException $e) {
            // Still busy after busy_timeout: leave PDO with no transaction open, or every later one would be refused.
            $pdo->exec('BEGIN');
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Undoes a failed transaction without hiding why it failed: if the engine already ended the transaction (a
     * COMMIT that failed on a deferred constraint, $work that rolled back itself) there is nothing to undo, and a
     * rollBack() would throw "There is no active transaction" over the real error.
     */
    private function deshacer(\PDO $pdo, bool $anidada, string $punto): void
    {
        try {
            if (!$pdo->inTransaction()) {
                return;
            }
            if ($anidada) {
                $pdo->exec("ROLLBACK TO SAVEPOINT {$punto}");
                $pdo->exec("RELEASE SAVEPOINT {$punto}");
            } else {
                $pdo->rollBack();
            }
        } catch (\PDOException) {
            // The error that matters is the one $work threw, which the caller is about to get.
        }
    }
}
