<?php

declare(strict_types=1);

namespace Tests\App\Support;

use App\Support\Nucleo\Tiempo;
use PHPUnit\Framework\TestCase;

final class TiempoTest extends TestCase
{
    private int $ahora;

    protected function setUp(): void
    {
        $this->ahora = (int)strtotime('2026-12-22 10:30:00');
    }

    public function testMarcaIsTheTextOfATimestampColumn(): void
    {
        $this->assertSame('2026-12-22 10:30:00', Tiempo::marca($this->ahora));
        $this->assertSame(date('Y-m-d H:i:s'), Tiempo::marca(), 'without an instant it is now');
        $this->assertSame('2026-12-22', Tiempo::dia($this->ahora));
        $this->assertSame(date('Y-m-d'), Tiempo::dia());
    }

    public function testThePlazosAreCountedBackFromTheInstantGiven(): void
    {
        $this->assertSame('2025-12-22 10:30:00', Tiempo::marca(Tiempo::haceMeses(12, $this->ahora)));
        $this->assertSame('2026-12-15 10:30:00', Tiempo::marca(Tiempo::haceDias(7, $this->ahora)));
        $this->assertSame($this->ahora, Tiempo::haceMeses(0, $this->ahora));
    }

    public function testHorasAndDiasCountWholeUnitsAndNeverGoNegative(): void
    {
        $this->assertSame(27, Tiempo::horasDesde('2026-12-21 07:30:00', $this->ahora));
        $this->assertSame(1, Tiempo::diasDesde('2026-12-21 07:30:00', $this->ahora), '27 hours are one whole day');
        $this->assertSame(0, Tiempo::diasDesde('2026-12-22 10:00:00', $this->ahora));
        $this->assertSame(0, Tiempo::horasDesde('2026-12-23 00:00:00', $this->ahora), 'a mark in the future is 0, not -13');
    }

    public function testLaDuracionPasaADiasDesdeLas24Horas(): void
    {
        $this->assertSame(['0 h', '23 h', '1 d 0 h', '2 d 12 h'], array_map(Tiempo::duracion(...), [0, 23, 24, 60]));
    }
}
