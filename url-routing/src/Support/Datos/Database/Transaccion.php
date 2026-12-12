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
            $pdo->beginTransaction();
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
