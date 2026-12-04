<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Controllers\CohortesController;
use PHPUnit\Framework\TestCase;

/** El mapeo de las cohortes al CSV, con valores todos distintos para que una columna cambiada de lugar se note (el seed tiene m1 = m2). */
final class CohortesCsvTest extends TestCase
{
    public function testCadaColumnaSaleDeSuCampo(): void
    {
        $filas = CohortesController::filasParaExportar([
            ['cohorte' => '2026-03', 'meses_cerrados' => '9', 'total' => '100', 'm0' => '10', 'm1' => '20', 'm2' => '30', 'm3' => '40'],
            ['cohorte' => '2026-04', 'meses_cerrados' => 0, 'total' => 7, 'm0' => 1, 'm1' => 2, 'm2' => 3, 'm3' => 4],
        ]);

        self::assertSame([
            ['2026-03', 100, 10, 20, 30, 40, 9],
            ['2026-04', 7, 1, 2, 3, 4, 0],
        ], $filas);
    }

    public function testSinCohortesNoHayFilas(): void
    {
        self::assertSame([], CohortesController::filasParaExportar([]));
    }
}
