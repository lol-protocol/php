<?php

declare(strict_types=1);

namespace Tests\Support;

/** El proveedor `drivers` de las pruebas que se repiten en cada motor de base de datos disponible (ver TestDatabases). */
trait EnCadaMotor
{
    /** @return array<string, array{string}> */
    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }
}
