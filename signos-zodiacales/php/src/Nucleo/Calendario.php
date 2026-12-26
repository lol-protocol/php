<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use LogicException;

/** Aritmética de fechas sin huso ni año bisiesto, y los días julianos. Uso interno: la API es Zodiaco. */
final class Calendario
{
    // Para repartir un signo en tramos (decanatos, los 72) se usa un año de 365 días: el 29/02 cuenta como el 28/02. Así
    // un tramo es el mismo todos los años y su día no se corre en los bisiestos.
    private const DIAS_POR_MES = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

    /** El módulo matemático (el resultado nunca es negativo), como el % de Python. */
    public static function modulo(int $n, int $m): int
    {
        return (($n % $m) + $m) % $m;
    }

    /**
     * Si [mes, día] cae entre $desde y $hasta, inclusive; el rango puede cruzar el fin de año.
     *
     * @param array{0: int, 1: int} $mesDia
     * @param array{0: int, 1: int} $desde
     * @param array{0: int, 1: int} $hasta
     */
    public static function enRango(array $mesDia, array $desde, array $hasta): bool
    {
        if ($desde <= $hasta) {
            return $desde <= $mesDia && $mesDia <= $hasta;
        }
        return $mesDia >= $desde || $mesDia <= $hasta;
    }

    /**
     * El valor del primero de los $candidatos [desde, hasta, valor] cuyo rango contiene [mes, día]; $ninguno encabeza el error.
     *
     * @param array{0: int, 1: int} $mesDia
     * @param iterable<array{array{0: int, 1: int}, array{0: int, 1: int}, mixed}> $candidatos
     */
    public static function elQueCubre(array $mesDia, iterable $candidatos, string $ninguno): mixed
    {
        foreach ($candidatos as [$desde, $hasta, $valor]) {
            if (self::enRango($mesDia, $desde, $hasta)) {
                return $valor;
            }
        }
        throw new LogicException(sprintf('%s cubre el %02d/%02d', $ninguno, $mesDia[1], $mesDia[0]));
    }

    /** Medianoche UTC del año, mes y día dados: sin huso ni horario de verano que cambien el día. */
    public static function fecha(int $anio, int $mes, int $dia): DateTimeImmutable
    {
        return (new DateTimeImmutable('today', new DateTimeZone('UTC')))->setDate($anio, $mes, $dia)->setTime(0, 0);
    }

    /**
     * El [mes, día] de una fecha, como lo comparan enRango() y diaDelAnio().
     *
     * @return array{0: int, 1: int}
     */
    public static function mesDia(DateTimeInterface $fecha): array
    {
        return [(int) $fecha->format('n'), (int) $fecha->format('j')];
    }

    public static function dia(DateTimeInterface $fecha): DateTimeImmutable
    {
        return self::fecha((int) $fecha->format('Y'), (int) $fecha->format('n'), (int) $fecha->format('j'));
    }

    /**
     * El día 1–365 de un [mes, día] en un año sin 29 de febrero (el 29/02 cuenta como el 28/02).
     *
     * @param array{0: int, 1: int} $mesDia
     */
    public static function diaDelAnio(array $mesDia): int
    {
        [$mes, $dia] = $mesDia;
        return array_sum(array_slice(self::DIAS_POR_MES, 0, $mes - 1)) + min($dia, self::DIAS_POR_MES[$mes - 1]);
    }

    /**
     * Lo inverso de diaDelAnio(): el [mes, día] de un día 1–365 (pasarse de 365 da la vuelta al año).
     *
     * @return array{0: int, 1: int}
     */
    public static function mesDiaDelDia(int $diaDelAnio): array
    {
        $n = self::modulo($diaDelAnio - 1, 365) + 1;
        foreach (self::DIAS_POR_MES as $i => $dias) {
            if ($n <= $dias) {
                return [$i + 1, $n];
            }
            $n -= $dias;
        }
        throw new LogicException('un día del año tiene que estar entre 1 y 365');
    }

    /** El día juliano de un instante, con sus fracciones de segundo (getTimestamp() las descarta), como en Python. */
    public static function diaJuliano(DateTimeInterface $instante): float
    {
        return ($instante->getTimestamp() + (int) $instante->format('u') / 1e6) / 86400 + 2440587.5;
    }

    /** Los grados llevados a [0, 360). Con un negativo diminuto, la resta da 360.0 justo por redondeo: es 0. */
    public static function modulo360(float $grados): float
    {
        $resto = $grados - 360.0 * floor($grados / 360.0);
        return $resto >= 360.0 ? 0.0 : $resto;
    }
}
