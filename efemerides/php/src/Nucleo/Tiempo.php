<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/** Escalas de tiempo: el año con decimales de un día juliano y ΔT (la diferencia entre el tiempo terrestre y el universal). */
final class Tiempo
{
    /** Año con decimales de un día juliano (para ΔT, la ayanamsa y los tramos de incertidumbre). */
    public static function anioDecimal(float $jd): float
    {
        return 2000 + ($jd - Constantes::J2000) / 365.25;
    }

    /** ΔT = TT − UT en segundos: la parábola de largo plazo de Morrison y Stephenson. */
    public static function deltaT(float $jd): float
    {
        Validacion::comprobarFinito($jd, 'jd');
        $siglosDesde1820 = (self::anioDecimal($jd) - 1820) / 100;
        return -20 + 32 * $siglosDesde1820 * $siglosDesde1820;
    }

    /** Los siglos TT desde J2000 de un día juliano en UT: el tiempo con que se evalúan los planetas y la Luna. */
    public static function siglosDesdeJ2000(float $jdUT): float
    {
        return ($jdUT + self::deltaT($jdUT) / 86400 - Constantes::J2000) / Constantes::DIAS_POR_SIGLO;
    }
}
