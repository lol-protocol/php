<?php

declare(strict_types=1);

namespace App\Support\Datos\Conexion;

use App\Support\Datos\Database\Reintento;
use App\Support\Datos\Database\Sentencias;

/**
 * Transactions, retries on a unique-key clash and the next number of a column.
 *
 * Part of App\Support\Datos\Database (its constants and state): it only holds the methods.
 */
trait Transacciones
{
    /**
     * Runs $work in a transaction: it commits if $work returns and rolls everything back if it throws,
     * and the exception goes on.
     *
     * It can be nested. A call inside another one (or inside a transaction somebody opened on the PDO
     * itself) does not begin a second transaction, which both engines refuse; it opens a SAVEPOINT. If the
     * inner $work throws, only what it did is undone, and the outer one can catch that and go on, or let it
     * through and undo everything. So a repository method that opens its own transaction can be called from
     * another that already did.
     *
     * @template T
     * @param callable(self): T $work
     * @return T
     */
    public function transaccion(callable $work): mixed
    {
        return $this->transaccion->correr($this->pdo(), $this, $work);
    }

    /**
     * The next number of $columna in $tabla (MAX + 1, 1 for an empty table), among the rows where every
     * $donde column (column => value) matches. Two people asking at the same moment would read the same maximum,
     * so call it inside a transaction: on PostgreSQL it takes the turn for $tabla until that transaction ends
     * (SQLite already gave the turn when it began), and the next one reads what this one wrote.
     * transaccionConReintento() still covers whoever writes a number without asking here.
     *
     * @param array<string, int|string> $donde
     */
    public function siguienteNumero(string $tabla, string $columna, array $donde = []): int
    {
        [$sql, $params] = Sentencias::siguienteNumero($tabla, $columna, $donde);
        // A statement of its own: the MAX has to be read after the turn arrives, not before.
        if ($this->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'pgsql') {
            $this->valor('SELECT pg_advisory_xact_lock(hashtext(?))', [$tabla]);
        }

        return (int)$this->valor($sql, $params);
    }

    /** Whether the database refused a write because the row already exists (see Reintento). */
    public static function esChoqueDeUnicidad(\PDOException $e): bool
    {
        return Reintento::esChoqueDeUnicidad($e);
    }

    /**
     * transaction(), tried again (the whole of it, so it reads the numbers the winner left) when it loses a
     * race for a unique value (see esChoqueDeUnicidad()); any other error, or the last attempt's, is thrown.
     *
     * @template T
     * @param callable(self): T $work
     * @return T
     */
    public function transaccionConReintento(callable $work, int $intentos = self::INTENTOS_DE_NUMERO): mixed
    {
        return Reintento::conReintento(fn() => $this->transaccion($work), $intentos);
    }
}
