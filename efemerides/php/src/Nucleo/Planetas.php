<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/**
 * El Sol y los siete planetas: elementos keplerianos aproximados del JPL (Standish y Williams), la Tabla 1 entre 1800 y 2050
 * y la Tabla 2 (con sus términos extra para los cuatro gigantes) fuera de ese tramo. La Tierra es el baricentro Tierra-Luna y
 * el Sol, su opuesto. El tiempo `$t` de esta clase son siglos TT desde J2000.
 */
final class Planetas
{
    /** Resuelve la ecuación de Kepler por Newton y devuelve la anomalía excéntrica, en radianes. */
    private static function anomaliaExcentrica(float $anomaliaMediaGrados, float $excentricidad): float
    {
        $anomaliaMedia = $anomaliaMediaGrados * Constantes::RADIANES_POR_GRADO;
        $anomalia = $anomaliaMedia + $excentricidad * sin($anomaliaMedia);
        for ($i = 0; $i < 50; $i++) {
            $correccion = ($anomaliaMedia - ($anomalia - $excentricidad * sin($anomalia))) / (1 - $excentricidad * cos($anomalia));
            $anomalia += $correccion;
            if (abs($correccion) < 1e-12) {
                break;
            }
        }
        return $anomalia;
    }

    /**
     * Los seis elementos orbitales de un cuerpo en `$t`: cada uno es su valor en J2000 más su velocidad por siglo.
     *
     * @return array<string, float>
     */
    private static function elementosEn(string $nombre, float $t, bool $usaTabla1): array
    {
        $modelo = Modelo::datos();
        $coeficientes = ($usaTabla1 ? $modelo['tabla1']['elementos'] : $modelo['tabla2']['elementos'])[$nombre];
        $elementos = [];
        foreach ($modelo['orden_elementos'] as $clave) {
            $elementos[$clave] = $coeficientes[$clave][0] + $coeficientes[$clave][1] * $t;
        }
        return $elementos;
    }

    /** ¿Cae `$t` en el tramo de la Tabla 1 del JPL (1800 a 2050)? Fuera de él se usa la Tabla 2. */
    public static function usaTabla1En(float $t): bool
    {
        $tabla1 = Modelo::datos()['tabla1'];
        return $t >= $tabla1['desde_T'] && $t <= $tabla1['hasta_T'];
    }

    /**
     * Posición heliocéntrica (x, y, z) de un cuerpo en la eclíptica media de J2000, en ua.
     *
     * @return array{x: float, y: float, z: float}
     */
    public static function vectorHeliocentrico(string $nombre, float $t): array
    {
        $modelo = Modelo::datos();
        $radianes = Constantes::RADIANES_POR_GRADO;
        $usaTabla1 = self::usaTabla1En($t);
        $el = self::elementosEn($nombre, $t, $usaTabla1);
        $argumentoDelPerihelio = $el['varpi'] - $el['Omega'];
        $anomaliaMedia = $el['L'] - $el['varpi'];
        if (!$usaTabla1 && isset($modelo['tabla2']['terminos_m'][$nombre])) {
            $extra = $modelo['tabla2']['terminos_m'][$nombre];
            $anomaliaMedia += $extra['b'] * $t * $t + $extra['c'] * cos($extra['f'] * $t * $radianes) + $extra['s'] * sin($extra['f'] * $t * $radianes);
        }
        $anomaliaMedia = fmod(fmod($anomaliaMedia + 180, 360) + 360, 360) - 180;
        $u = self::anomaliaExcentrica($anomaliaMedia, $el['e']);
        // Posición en el plano de la órbita, con el Sol en el origen y el perihelio en el eje x.
        $xOrbita = $el['a'] * (cos($u) - $el['e']);
        $yOrbita = $el['a'] * sqrt(1 - $el['e'] * $el['e']) * sin($u);
        $cosArgumento = cos($argumentoDelPerihelio * $radianes);
        $senArgumento = sin($argumentoDelPerihelio * $radianes);
        $cosNodo = cos($el['Omega'] * $radianes);
        $senNodo = sin($el['Omega'] * $radianes);
        $cosInclinacion = cos($el['I'] * $radianes);
        $senInclinacion = sin($el['I'] * $radianes);
        return [
            'x' => ($cosArgumento * $cosNodo - $senArgumento * $senNodo * $cosInclinacion) * $xOrbita
                + (-$senArgumento * $cosNodo - $cosArgumento * $senNodo * $cosInclinacion) * $yOrbita,
            'y' => ($cosArgumento * $senNodo + $senArgumento * $cosNodo * $cosInclinacion) * $xOrbita
                + (-$senArgumento * $senNodo + $cosArgumento * $cosNodo * $cosInclinacion) * $yOrbita,
            'z' => ($senArgumento * $senInclinacion) * $xOrbita + ($cosArgumento * $senInclinacion) * $yOrbita,
        ];
    }

    /** Precesión general en longitud desde J2000, en grados. */
    public static function precesion(float $t): float
    {
        $p = Modelo::datos()['precesion_segundos'];
        return ($p[0] * $t + $p[1] * $t * $t) / 3600;
    }

    /**
     * Las longitudes eclípticas tropicales geocéntricas (0 a 360°) del Sol y de los siete planetas para `$t` siglos TT desde
     * J2000: el vector Tierra-planeta, girado por la precesión.
     *
     * @return array<string, float>
     */
    public static function longitudesDeSolYPlanetas(float $t): array
    {
        $radianes = Constantes::RADIANES_POR_GRADO;
        $p = self::precesion($t);
        $tierra = self::vectorHeliocentrico('tierra_luna', $t);
        $longitudes = ['sol' => Matematicas::normalizarGrados(atan2(-$tierra['y'], -$tierra['x']) / $radianes + $p)];
        foreach (Constantes::PLANETAS as $planeta) {
            $v = self::vectorHeliocentrico($planeta, $t);
            $longitudes[$planeta] = Matematicas::normalizarGrados(atan2($v['y'] - $tierra['y'], $v['x'] - $tierra['x']) / $radianes + $p);
        }
        return $longitudes;
    }
}
