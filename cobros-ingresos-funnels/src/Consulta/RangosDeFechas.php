<?php

declare(strict_types=1);

namespace App\Consulta;

use DateTimeImmutable;

/** La aritmetica de fechas de los periodos (FiltroDePeriodo lee lo que pide la URL; esto calcula con ello): sin estado ni peticion. */
final class RangosDeFechas
{
    /** @return array{0: string, 1: string} [desde, hasta] en formato Y-m-d */
    public static function rango(int $meses): array
    {
        $hasta = new DateTimeImmutable('today');
        return [self::restarMeses($hasta, $meses)->format('Y-m-d'), $hasta->format('Y-m-d')];
    }

    /**
     * Resta meses sin que el dia se desborde al mes siguiente. PHP resuelve
     * "2026-05-31 -3 months" como 2026-03-03, porque febrero no tiene 31 dias
     * y el modify() se pasa de largo: los "ultimos 3 meses" arrancaban tres
     * dias tarde, en silencio, cada vez que hoy caia cerca de fin de mes. La
     * fecha correcta es el ultimo dia real del mes destino (2026-02-28).
     */
    public static function restarMeses(DateTimeImmutable $fecha, int $meses): DateTimeImmutable
    {
        $resultado = $fecha->modify("-{$meses} months");
        if ($resultado->format('j') === $fecha->format('j')) {
            return $resultado;
        }

        return $resultado->modify('first day of this month')->modify('-1 day');
    }

    /**
     * El mismo largo de rango, inmediatamente anterior a [desde, hasta],
     * para poder comparar un periodo contra el anterior.
     * @return array{0: string, 1: string} [desde, hasta] en formato Y-m-d
     */
    public static function rangoAnterior(string $desde, string $hasta): array
    {
        $desdeD = new DateTimeImmutable($desde);
        $hastaD = new DateTimeImmutable($hasta);
        $dias = $hastaD->diff($desdeD)->days;

        $hastaAnterior = $desdeD->modify('-1 day');
        $desdeAnterior = $hastaAnterior->modify("-{$dias} days");

        return [self::comoFechaDeLaBase($desdeAnterior), self::comoFechaDeLaBase($hastaAnterior)];
    }

    /**
     * El mismo rango de fechas pero un año calendario antes, para comparar
     * un periodo contra el mismo periodo del año pasado.
     * @return array{0: string, 1: string} [desde, hasta] en formato Y-m-d
     */
    public static function rangoAnioAnterior(string $desde, string $hasta): array
    {
        return [
            self::comoFechaDeLaBase(self::restarMeses(new DateTimeImmutable($desde), 12)),
            self::comoFechaDeLaBase(self::restarMeses(new DateTimeImmutable($hasta), 12)),
        ];
    }

    /**
     * La fecha como Y-m-d, topada en 0001-01-01: al restar un periodo largo (o un anio al primero) se cae antes del anio 1,
     * que PostgreSQL rechaza y dejaba el tablero en un 500.
     */
    private static function comoFechaDeLaBase(DateTimeImmutable $fecha): string
    {
        return (int) $fecha->format('Y') < 1 ? '0001-01-01' : $fecha->format('Y-m-d');
    }
}
