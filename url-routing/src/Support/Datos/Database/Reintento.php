<?php

declare(strict_types=1);

namespace App\Support\Datos\Database;

/** Trying a write again when it loses a race for a unique value. */
final class Reintento
{
    /**
     * Whether the database refused a write because the row already exists (PostgreSQL gives SQLSTATE 23505;
     * SQLite gives the generic 23000, so its message is read). A CHECK, a foreign key or a database that is
     * down is not this: it would fail the same way every time.
     */
    public static function esChoqueDeUnicidad(\PDOException $e): bool
    {
        if ((string)$e->getCode() === '23505') {
            return true;
        }
        $mensaje = strtolower($e->getMessage());

        return str_contains($mensaje, 'duplicate key') || str_contains($mensaje, 'unique constraint failed');
    }

    /**
     * Runs $transaccion again (the whole of it, so it reads the numbers the winner left) while it fails with a clash
     * of unique values; any other error, or the last attempt's, is thrown.
     *
     * @template T
     * @param callable(): T $transaccion
     * @return T
     */
    public static function conReintento(callable $transaccion, int $intentos): mixed
    {
        for ($intento = 1; ; $intento++) {
            try {
                return $transaccion();
            } catch (\PDOException $e) {
                if ($intento >= $intentos || !self::esChoqueDeUnicidad($e)) {
                    throw $e;
                }
            }
        }
    }
}
