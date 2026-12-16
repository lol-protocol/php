<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use InvalidArgumentException;

/**
 * El zodiaco: el signo de una longitud (tropical, o sideral con la ayanamsa de Lahiri), qué tan cerca está del límite de su
 * signo y la incertidumbre declarada del cálculo.
 */
final class Zodiaco
{
    /** Distancia entre el equinoccio tropical y el origen sideral (ayanamsa de Lahiri), en grados. */
    public static function ayanamsa(float $jd): float
    {
        Validacion::comprobarFinito($jd, 'jd');
        $a = Modelo::datos()['ayanamsa_lahiri'];
        return $a['j2000'] + ($jd - Constantes::J2000) / 365.25 * $a['por_anio_segundos'] / 3600;
    }

    /** Una longitud tropical pasada al zodiaco que se pide (en el sideral se le resta la ayanamsa), en [0, 360). */
    public static function longitudEnZodiaco(float $longitudTropical, string $sistema, ?float $jdUT): float
    {
        return Matematicas::normalizarGrados($longitudTropical - ($sistema === 'sideral' ? self::ayanamsa((float) $jdUT) : 0.0));
    }

    /**
     * El signo de una longitud tropical, o sideral (Lahiri) si se pide. Con el zodiaco sideral hace falta `$jdUT`: la
     * ayanamsa crece unos 50″ al año y sin la fecha el resultado sería un signo equivocado.
     *
     * @return array{signo: string, indice: int, grado: float}
     */
    public static function signoDeLongitud(float $longitud, string $sistema = 'tropical', ?float $jdUT = null): array
    {
        Validacion::comprobarSistema($sistema);
        if (!is_finite($longitud)) {
            throw new InvalidArgumentException('longitud debe ser un número finito');
        }
        if ($sistema === 'sideral' && ($jdUT === null || !is_finite($jdUT))) {
            throw new InvalidArgumentException('con el zodiaco sideral hace falta jdUT, el día juliano: la ayanamsa cambia con los años');
        }
        $longitudEnElSigno = self::longitudEnZodiaco($longitud, $sistema, $jdUT);
        $indice = min(11, (int) floor($longitudEnElSigno / 30));
        return ['signo' => Modelo::signos()[$indice], 'indice' => $indice, 'grado' => $longitudEnElSigno - $indice * 30];
    }

    /**
     * La incertidumbre declarada, en grados, de la longitud de un cuerpo en un día juliano: el error máximo medido contra
     * JPL Horizons en ese tramo de años, con holgura (ver «incertidumbre_grados» en datos/estatico/modelo.json).
     */
    public static function incertidumbre(string $cuerpo, float $jd): float
    {
        Validacion::comprobarFinito($jd, 'jd');
        $tabla = Modelo::datos()['incertidumbre_grados'];
        if (!isset($tabla['por_cuerpo'][$cuerpo])) {
            throw new InvalidArgumentException("cuerpo desconocido: '$cuerpo'");
        }
        $porTramo = $tabla['por_cuerpo'][$cuerpo];
        $anio = Tiempo::anioDecimal($jd);
        $limites = $tabla['tramos_hasta_anio'];
        return (float) $porTramo[$anio < $limites[0] ? 0 : ($anio < $limites[1] ? 1 : ($anio < $limites[2] ? 2 : 3))];
    }

    /**
     * Qué tan cerca está una longitud (ya en el zodiaco que se use) del límite de su signo: los grados que le faltan al
     * límite más cercano y el signo que hay al otro lado.
     *
     * @return array{margen: float, vecino: string}
     */
    public static function margenDeSigno(float $longitud): array
    {
        Validacion::comprobarFinito($longitud, 'longitud');
        $longitudNormal = Matematicas::normalizarGrados($longitud);
        $indice = min(11, (int) floor($longitudNormal / 30));
        $gradoEnElSigno = $longitudNormal - $indice * 30;
        $cercaDelInicio = $gradoEnElSigno < 15;
        return [
            'margen' => $cercaDelInicio ? $gradoEnElSigno : 30 - $gradoEnElSigno,
            'vecino' => Modelo::signos()[$cercaDelInicio ? ($indice + 11) % 12 : ($indice + 1) % 12],
        ];
    }
}
