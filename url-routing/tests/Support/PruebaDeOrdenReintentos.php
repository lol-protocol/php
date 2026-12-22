<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Lo común de las pruebas de OrdenReintentos: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeOrdenReintentos extends TestCase
{
    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    /** A SQLite catalog whose INSERTs of an order are counted, and fail on the attempts $fallan with $mensaje. */
    protected function catalogoQueFalla(?string $mensaje, int $fallan, int &$intentos): Database
    {
        $db = TestDatabases::fresh('sqlite', 'pos', seed: true);
        $pdo = $db->pdo();
        \App\Support\Datos\Database\FuncionesSqlite::registrar($pdo, 'cuenta_intento', static function () use (&$intentos): int {
            return ++$intentos;
        }, 0);
        $falla = $mensaje === null ? '' : "SELECT RAISE(ABORT, '{$mensaje}') WHERE cuenta_intento() <= {$fallan};";
        $cuenta = $mensaje === null ? 'SELECT cuenta_intento();' : '';
        $pdo->exec("CREATE TEMP TRIGGER cuenta_ordenes BEFORE INSERT ON ordenes BEGIN {$falla}{$cuenta} END");

        return $db;
    }
}
