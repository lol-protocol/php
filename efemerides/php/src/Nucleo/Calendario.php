<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use InvalidArgumentException;

/**
 * Calendarios juliano y gregoriano: día juliano, fecha de un día juliano, validación y conversión entre calendarios. Los
 * algoritmos son los del capítulo 7 de «Astronomical Algorithms» de Meeus. Los años son astronómicos (1 a. C. = 0).
 */
final class Calendario
{
    /** Año astronómico desde un año «a. C.» («aC») o «d. C.» («dC»): 1 a. C. es el año 0. */
    public static function anioAstronomico(int $anio, string $era): int
    {
        if ($anio < 1) {
            throw new InvalidArgumentException('anio debe ser 1 o más (la era se indica aparte)');
        }
        return match ($era) {
            'dC' => $anio,
            'aC' => 1 - $anio,
            default => throw new InvalidArgumentException("era debe ser 'aC' o 'dC', no '$era'"),
        };
    }

    /** El día juliano (a las 0 h UT del día dado; con decimales en el día, la hora) de una fecha de un calendario. */
    public static function diaJuliano(int $anio, int $mes, float $dia, string $calendario): float
    {
        Validacion::comprobarCalendario($calendario);
        Validacion::comprobarMes($mes);
        Validacion::comprobarFinito($dia, 'dia');
        // Enero y febrero cuentan como los meses 13 y 14 del año anterior.
        $anioDeCuenta = $mes <= 2 ? $anio - 1 : $anio;
        $mesDeCuenta = $mes <= 2 ? $mes + 12 : $mes;
        $correccionGregoriana = 0.0;
        if ($calendario === 'gregoriano') {
            $siglos = floor($anioDeCuenta / 100);
            $correccionGregoriana = 2 - $siglos + floor($siglos / 4);
        }
        return floor(365.25 * ($anioDeCuenta + 4716)) + floor(30.6001 * ($mesDeCuenta + 1)) + $dia + $correccionGregoriana - 1524.5;
    }

    /**
     * La fecha de un día juliano en un calendario: ['anio' => int, 'mes' => int, 'dia' => float] con el día fraccionario.
     *
     * @return array{anio: int, mes: int, dia: float}
     */
    public static function fechaDeDiaJuliano(float $jd, string $calendario): array
    {
        Validacion::comprobarFinito($jd, 'jd');
        Validacion::comprobarCalendario($calendario);
        $diaEntero = floor($jd + 0.5);
        $fraccionDeDia = $jd + 0.5 - $diaEntero;
        $diaJulianizado = $diaEntero;
        if ($calendario === 'gregoriano') {
            $siglosGregorianos = floor(($diaEntero - 1867216.25) / 36524.25);
            $diaJulianizado = $diaEntero + 1 + $siglosGregorianos - floor($siglosGregorianos / 4);
        }
        $diaDesdeMarzo = $diaJulianizado + 1524;
        $anioDeCuenta = floor(($diaDesdeMarzo - 122.1) / 365.25);
        $diasDelAnio = floor(365.25 * $anioDeCuenta);
        $mesDeCuenta = floor(($diaDesdeMarzo - $diasDelAnio) / 30.6001);
        $dia = $diaDesdeMarzo - $diasDelAnio - floor(30.6001 * $mesDeCuenta) + $fraccionDeDia;
        $mes = (int) ($mesDeCuenta < 14 ? $mesDeCuenta - 1 : $mesDeCuenta - 13);
        return ['anio' => (int) ($mes > 2 ? $anioDeCuenta - 4716 : $anioDeCuenta - 4715), 'mes' => $mes, 'dia' => $dia];
    }

    /**
     * Comprueba que la fecha existe en ese calendario (el 29 de febrero de 1900 existe en el juliano y no en el gregoriano;
     * el 31 de abril no existe en ninguno) y que cae en el rango que cubren las tablas. Devuelve el día juliano de sus 0 h.
     */
    public static function validarFecha(int $anio, int $mes, int $dia, string $calendario): float
    {
        Validacion::comprobarCalendario($calendario);
        if ($anio < Constantes::ANIO_MINIMO || $anio > Constantes::ANIO_MAXIMO) {
            throw new InvalidArgumentException('anio debe estar entre ' . Constantes::ANIO_MINIMO . ' y ' . Constantes::ANIO_MAXIMO . " (año astronómico), no $anio");
        }
        Validacion::comprobarMes($mes);
        Validacion::comprobarDiaDelMes($dia);
        $jd = self::diaJuliano($anio, $mes, (float) $dia, $calendario);
        $deVuelta = self::fechaDeDiaJuliano($jd, $calendario);
        if ($deVuelta['anio'] !== $anio || $deVuelta['mes'] !== $mes || $deVuelta['dia'] !== (float) $dia) {
            throw new InvalidArgumentException("el $dia/$mes/$anio no existe en el calendario $calendario");
        }
        return $jd;
    }

    /**
     * La misma fecha en el otro calendario (o en el mismo: la devuelve igual).
     *
     * @return array{anio: int, mes: int, dia: int}
     */
    public static function convertirFecha(int $anio, int $mes, int $dia, string $desde, string $hacia): array
    {
        $jd = self::validarFecha($anio, $mes, $dia, $desde);
        $fecha = self::fechaDeDiaJuliano($jd, $hacia);
        return ['anio' => $fecha['anio'], 'mes' => $fecha['mes'], 'dia' => (int) round($fecha['dia'])];
    }

    /**
     * El primer día juliano del cálculo: cubre el primer día de ANIO_MINIMO en los dos calendarios (que ahí se llevan decenas de
     * días) y dos días más para la hora y el huso (hasta 14 h).
     */
    public static function jdMinimo(): float
    {
        return min(self::diaJuliano(Constantes::ANIO_MINIMO, 1, 1.0, 'juliano'), self::diaJuliano(Constantes::ANIO_MINIMO, 1, 1.0, 'gregoriano')) - 2;
    }

    /** El último día juliano del cálculo: el último día de ANIO_MAXIMO en los dos calendarios, y tres días más. */
    public static function jdMaximo(): float
    {
        return max(self::diaJuliano(Constantes::ANIO_MAXIMO, 12, 31.0, 'juliano'), self::diaJuliano(Constantes::ANIO_MAXIMO, 12, 31.0, 'gregoriano')) + 3;
    }

    /** Lanza si el día juliano no es finito o cae fuera del rango que cubren las tablas. */
    public static function comprobarDiaJulianoEnRango(float $jd): void
    {
        Validacion::comprobarFinito($jd, 'jd');
        if ($jd < self::jdMinimo() || $jd > self::jdMaximo()) {
            throw new InvalidArgumentException('la fecha debe estar entre los años ' . Constantes::ANIO_MINIMO . ' y ' . Constantes::ANIO_MAXIMO);
        }
    }
}
