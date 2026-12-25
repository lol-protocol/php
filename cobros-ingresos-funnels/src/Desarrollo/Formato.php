<?php

declare(strict_types=1);

namespace App\Desarrollo;

use DateTimeImmutable;

/** Como se escriben las fechas y los montos de los datos de ejemplo. */
final class Formato
{
    public static function fecha(DateTimeImmutable $d): string
    {
        return $d->format('Y-m-d');
    }

    /**
     * Un monto redondeado a los decimales de su moneda, con tope en 3 (las columnas de monto son NUMERIC(15, 3), migracion 019).
     *
     * @param array<string, int> $decimalesPorMoneda
     */
    public static function enLaMoneda(float $monto, string $moneda, array $decimalesPorMoneda): float
    {
        return round($monto, min($decimalesPorMoneda[$moneda] ?? 2, 3));
    }

    /** Dias enteros entre dos fechas (de 24 horas: con un cambio de hora en el medio, el ultimo dia puede no contar). */
    public static function diasEntre(DateTimeImmutable $desde, DateTimeImmutable $hasta): int
    {
        return intdiv($hasta->getTimestamp() - $desde->getTimestamp(), 86400);
    }
}
