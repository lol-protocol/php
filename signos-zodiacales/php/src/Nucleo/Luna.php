<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use DateTimeInterface;

/** La longitud de la Luna y el nakshatra por el que pasa. Uso interno: la API es Zodiaco. */
final class Luna
{
    /** El día juliano de J2000.0 (1/01/2000 a las 12:00), desde donde cuentan las dos series. */
    private const J2000 = 2451545.0;

    /** Ayanamsa de Lahiri (la distancia entre el zodiaco tropical y el sideral): 23°51′11″ en J2000.0 y unos 50,29″ al año. */
    private const AYANAMSA_J2000 = 23.85306;
    private const AYANAMSA_POR_ANIO = 50.29 / 3600;

    /**
     * Términos principales de la longitud de la Luna (Meeus, «Astronomical Algorithms», cap. 47): [D, M, M', F,
     * coeficiente en millonésimas de grado]. D es la elongación media; M y M', las anomalías medias del Sol y de la
     * Luna; F, el argumento de latitud.
     */
    private const TERMINOS_LUNARES = [
        [0, 0, 1, 0, 6288774], [2, 0, -1, 0, 1274027], [2, 0, 0, 0, 658314], [0, 0, 2, 0, 213618],
        [0, 1, 0, 0, -185116], [0, 0, 0, 2, -114332], [2, 0, -2, 0, 58793], [2, -1, -1, 0, 57066],
        [2, 0, 1, 0, 53322], [2, -1, 0, 0, 45758], [0, 1, -1, 0, -40923], [1, 0, 0, 0, -34720],
        [0, 1, 1, 0, -30383], [2, 0, 0, -2, 15327], [0, 0, 1, 2, -12528], [0, 0, 1, -2, 10980],
        [4, 0, -1, 0, 10675], [0, 0, 3, 0, 10034], [4, 0, -2, 0, 8548], [2, 1, -1, 0, -7888],
        [2, 1, 0, 0, -6766], [1, 0, -1, 0, -5163], [1, 1, 0, 0, 4987], [2, -1, 1, 0, 4036],
        [2, 0, 2, 0, 3994], [4, 0, 0, 0, 3861], [2, 0, -3, 0, 3665], [0, 1, -2, 0, -2689],
        [2, 0, -1, 2, -2602], [2, -1, -2, 0, 2390], [1, 0, 1, 0, -2348], [2, -2, 0, 0, 2236],
    ];

    /** Ver Zodiaco::longitudDeLaLuna(). */
    public static function longitudDeLaLuna(DateTimeInterface $instante): float
    {
        $t = (self::diaJuliano($instante) - self::J2000) / 36525.0;
        $media = 218.3164477 + 481267.88123421 * $t - 0.0015786 * $t * $t;
        $d = deg2rad(297.8501921 + 445267.1114034 * $t - 0.0018819 * $t * $t);
        $m = deg2rad(357.5291092 + 35999.0502909 * $t - 0.0001536 * $t * $t);
        $mp = deg2rad(134.9633964 + 477198.8675055 * $t + 0.0087414 * $t * $t);
        $f = deg2rad(93.2720950 + 483202.0175233 * $t - 0.0036539 * $t * $t);
        $e = 1 - 0.002516 * $t - 0.0000074 * $t * $t;
        $suma = 0.0;
        foreach (self::TERMINOS_LUNARES as [$cd, $cm, $cmp, $cf, $c]) {
            $suma += $c * ($e ** abs($cm)) * sin($cd * $d + $cm * $m + $cmp * $mp + $cf * $f);
        }
        $a1 = deg2rad(119.75 + 131.849 * $t);
        $a2 = deg2rad(53.09 + 479264.290 * $t);
        $suma += 3958 * sin($a1) + 1962 * sin(deg2rad($media) - $f) + 318 * sin($a2);
        return self::modulo360($media + $suma / 1e6);
    }

    /**
     * Ver Zodiaco::nakshatraDeInstante().
     *
     * @return array{nakshatra: array<string, mixed>, longitud_sideral: float}
     */
    public static function nakshatraDeInstante(DateTimeInterface $instante): array
    {
        $jd = self::diaJuliano($instante);
        $sideral = self::modulo360(self::longitudDeLaLuna($instante) - (self::AYANAMSA_J2000 + ($jd - self::J2000) / 365.25 * self::AYANAMSA_POR_ANIO));
        return ['nakshatra' => Datos::cargarArboles()['nakshatras'][self::posicionDelNakshatra($sideral)], 'longitud_sideral' => $sideral];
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

    /**
     * La posición (0 a 26) del nakshatra de una longitud sideral. Se multiplica antes de dividir, como en Python: así una
     * longitud justo en el límite (240°) no cae en el nakshatra anterior por redondeo.
     */
    public static function posicionDelNakshatra(float $sideral): int
    {
        return (int) ($sideral * 27 / 360);
    }
}
