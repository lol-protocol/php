<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Lo común de las pruebas de ActualizadoEn: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeActualizadoEn extends TestCase
{
    protected const JOSE = 6128473101;
    protected const JUAN = 6128473105;
    protected const DUPLICADO = 6128473190;
    protected const HIJO_DEL_DUPLICADO = 6128473191;
    protected const GARCIA = 582317;
    protected const GARCIA_SIN_TILDE = 582399;

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    protected static function fecha(Database $db, string $tabla, int $id): ?string
    {
        $fila = $db->fetchOne("SELECT actualizado_en FROM {$tabla} WHERE id = ?", [$id]);

        return $fila === null || $fila['actualizado_en'] === null ? null : (string)$fila['actualizado_en'];
    }
}
