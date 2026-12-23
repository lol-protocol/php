<?php

namespace SignosZodiacales\Nucleo;

use DateTimeImmutable;

/** Cinco métodos privados de Tramos. tramosDesde() llama a Tramos::largosDeTramos(). */
trait RetiradoDeTramos
{
    /** @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia. */
    private static function diasEntre(DateTimeImmutable $desde, DateTimeImmutable $hasta): int
    {
        return intdiv($hasta->getTimestamp() - $desde->getTimestamp(), 86400);
    }

    /**
     * @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales (dependían del año bisiesto); se conserva
     * como referencia. La fecha en que empezó el tramo del signo que contiene a $fecha.
     */
    private static function inicioDelSigno(DateTimeImmutable $fecha, array $signo, string $sistema): DateTimeImmutable
    {
        [$mes, $dia] = $signo[$sistema]['desde'];
        $inicio = Calendario::fecha((int) $fecha->format('Y'), $mes, $dia);
        return $inicio <= $fecha ? $inicio : Calendario::fecha((int) $fecha->format('Y') - 1, $mes, $dia);
    }

    /**
     * @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia.
     *
     * @param array<string, mixed> $signo
     */
    private static function finDelSigno(DateTimeImmutable $inicio, array $signo): DateTimeImmutable
    {
        [$mes, $dia] = $signo['tropical']['hasta'];
        $anio = (int) $inicio->format('Y');
        $fin = Calendario::fecha($anio, $mes, $dia);
        return $fin >= $inicio ? $fin : Calendario::fecha($anio + 1, $mes, $dia);
    }

    /**
     * @deprecated desde 1.3.1: los tramos ya no se calculan con fechas reales; se conserva como referencia. Los seis
     * tramos del signo que empieza en $inicio, como [desde, hasta].
     *
     * @param array<string, mixed> $signo
     * @return list<array{0: DateTimeImmutable, 1: DateTimeImmutable}>
     */
    private static function tramosDesde(DateTimeImmutable $inicio, array $signo): array
    {
        $tramos = [];
        $desde = $inicio;
        foreach (Tramos::largosDeTramos(self::diasEntre($inicio, self::finDelSigno($inicio, $signo)) + 1) as $dias) {
            $hasta = $desde->modify('+' . ($dias - 1) . ' days');
            $tramos[] = [$desde, $hasta];
            $desde = $hasta->modify('+1 day');
        }
        return $tramos;
    }

    /**
     * @deprecated desde 1.3.1: se conserva como referencia; los tramos usan mesDiaDelDia().
     *
     * @return array{0: int, 1: int}
     */
    private static function mesDia(DateTimeImmutable $fecha): array
    {
        return [(int) $fecha->format('n'), (int) $fecha->format('j')];
    }
}
