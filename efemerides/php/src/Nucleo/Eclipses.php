<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/**
 * Los eclipses de Sol y de Luna cercanos a un instante, con el método de Meeus (cap. 54). Port de js/nucleo/eclipses.js.
 *
 * @phpstan-type Argumentos array{jdeMedio: float, E: float, M: float, Mp: float, F: float, F1: float, A1: float, omega: float}
 * @phpstan-type Eclipse array{astro: string, clase: string, jd: float, jd_tt: float, gamma: float, magnitud: float|null, margen_horas: float}
 */
final class Eclipses
{
    private const LUNA_NUEVA_CERO = 2451550.09766;
    private const MES_SINODICO = 29.530588861;
    private const LUNACIONES_A_MIRAR = 24;

    private static function sen(float $grados): float
    {
        return sin(Matematicas::normalizarGrados($grados) * Constantes::RADIANES_POR_GRADO);
    }

    private static function coseno(float $grados): float
    {
        return cos(Matematicas::normalizarGrados($grados) * Constantes::RADIANES_POR_GRADO);
    }

    /** @return Argumentos */
    private static function argumentos(float $k): array
    {
        $t = $k / 1236.85;
        $F = 160.7108 + 390.67050284 * $k - 0.0016118 * $t * $t - 0.00000227 * $t * $t * $t + 0.000000011 * $t * $t * $t * $t;
        $omega = 124.7746 - 1.56375588 * $k + 0.0020672 * $t * $t + 0.00000215 * $t * $t * $t;
        return [
            'jdeMedio' => self::LUNA_NUEVA_CERO + self::MES_SINODICO * $k + 0.00015437 * $t * $t - 0.00000015 * $t * $t * $t + 0.00000000073 * $t * $t * $t * $t,
            'E' => 1 - 0.002516 * $t - 0.0000074 * $t * $t,
            'M' => 2.5534 + 29.1053567 * $k - 0.0000014 * $t * $t - 0.00000011 * $t * $t * $t,
            'Mp' => 201.5643 + 385.81693528 * $k + 0.0107582 * $t * $t + 0.00001238 * $t * $t * $t - 0.000000058 * $t * $t * $t * $t,
            'F' => $F,
            'F1' => $F - 0.02665 * self::sen($omega),
            'A1' => 299.77 + 0.107408 * $k - 0.009173 * $t * $t,
            'omega' => $omega,
        ];
    }

    /** @param Argumentos $a El instante del máximo (día juliano en TT). */
    private static function maximo(array $a, bool $esDeSol): float
    {
        ['E' => $E, 'M' => $m, 'Mp' => $mp, 'F1' => $f1] = $a;
        return $a['jdeMedio']
            + ($esDeSol ? -0.4075 : -0.4065) * self::sen($mp) + ($esDeSol ? 0.1721 : 0.1727) * $E * self::sen($m)
            + 0.0161 * self::sen(2 * $mp) - 0.0097 * self::sen(2 * $f1) + 0.0073 * $E * self::sen($mp - $m) - 0.005 * $E * self::sen($mp + $m)
            - 0.0023 * self::sen($mp - 2 * $f1) + 0.0021 * $E * self::sen(2 * $m) + 0.0012 * self::sen($mp + 2 * $f1) + 0.0006 * $E * self::sen(2 * $mp + $m)
            - 0.0004 * self::sen(3 * $mp) - 0.0003 * $E * self::sen($m + 2 * $f1) + 0.0003 * self::sen($a['A1']) - 0.0002 * $E * self::sen($m - 2 * $f1)
            - 0.0002 * $E * self::sen(2 * $mp - $m) - 0.0002 * self::sen($a['omega']);
    }

    /**
     * @param Argumentos $a
     * @return array{float, float} gamma y u
     */
    private static function gammaYSombra(array $a): array
    {
        ['E' => $E, 'M' => $m, 'Mp' => $mp, 'F1' => $f1] = $a;
        $P = 0.207 * $E * self::sen($m) + 0.0024 * $E * self::sen(2 * $m) - 0.0392 * self::sen($mp) + 0.0116 * self::sen(2 * $mp)
            - 0.0073 * $E * self::sen($mp + $m) + 0.0067 * $E * self::sen($mp - $m) + 0.0118 * self::sen(2 * $f1);
        $Q = 5.2207 - 0.0048 * $E * self::coseno($m) + 0.002 * $E * self::coseno(2 * $m) - 0.3299 * self::coseno($mp) - 0.006 * $E * self::coseno($mp + $m)
            + 0.0041 * $E * self::coseno($mp - $m);
        $gamma = ($P * self::coseno($f1) + $Q * self::sen($f1)) * (1 - 0.0048 * abs(self::coseno($f1)));
        $u = 0.0059 + 0.0046 * $E * self::coseno($m) - 0.0182 * self::coseno($mp) + 0.0004 * self::coseno(2 * $mp) - 0.0005 * self::coseno($m + $mp);
        return [$gamma, $u];
    }

    /** @return array{clase: string, magnitud: float|null}|null */
    private static function claseDeSol(float $gamma, float $u): ?array
    {
        $g = abs($gamma);
        if ($g > 1.5433 + $u) {
            return null;
        }
        if ($g > 0.9972) {
            if ($g < 0.9972 + abs($u)) {
                return ['clase' => $u < 0 ? 'total' : 'anular', 'magnitud' => null];
            }
            return ['clase' => 'parcial', 'magnitud' => (1.5433 + $u - $g) / (0.5461 + 2 * $u)];
        }
        if ($u < 0) {
            return ['clase' => 'total', 'magnitud' => null];
        }
        if ($u > 0.0047) {
            return ['clase' => 'anular', 'magnitud' => null];
        }
        return ['clase' => $u < 0.00464 * sqrt(1 - $gamma * $gamma) ? 'hibrido' : 'anular', 'magnitud' => null];
    }

    /** @return array{clase: string, magnitud: float|null}|null */
    private static function claseDeLuna(float $gamma, float $u): ?array
    {
        $g = abs($gamma);
        $umbral = (1.0128 - $u - $g) / 0.545;
        $penumbral = (1.5573 + $u - $g) / 0.545;
        if ($umbral >= 1) {
            return ['clase' => 'total', 'magnitud' => $umbral];
        }
        if ($umbral > 0) {
            return ['clase' => 'parcial', 'magnitud' => $umbral];
        }
        return $penumbral > 0 ? ['clase' => 'penumbral', 'magnitud' => $penumbral] : null;
    }

    private static function margenEnHoras(float $jd): float
    {
        $siglos = abs(Tiempo::anioDecimal($jd) - 2000) / 100;
        return 0.1 + 0.001 * $siglos * $siglos;
    }

    /** @return Eclipse|null El eclipse de la lunación k («sol» con k entera, «luna» con k y medio), o null si no lo hubo. */
    public static function eclipseDeLunacion(float $k, string $astro): ?array
    {
        $a = self::argumentos($k);
        if (abs(self::sen($a['F'])) > 0.36) {
            return null;
        }
        $esDeSol = $astro === 'sol';
        [$gamma, $u] = self::gammaYSombra($a);
        $tipo = $esDeSol ? self::claseDeSol($gamma, $u) : self::claseDeLuna($gamma, $u);
        if ($tipo === null) {
            return null;
        }
        $jdTT = self::maximo($a, $esDeSol);
        $jd = $jdTT - Tiempo::deltaT($jdTT) / 86400;
        return ['astro' => $astro, 'clase' => $tipo['clase'], 'jd' => $jd, 'jd_tt' => $jdTT, 'gamma' => $gamma, 'magnitud' => $tipo['magnitud'], 'margen_horas' => self::margenEnHoras($jd)];
    }

    /** @return Eclipse|null */
    private static function buscar(string $astro, float $desde, int $paso, float $jd): ?array
    {
        for ($i = 0; $i < self::LUNACIONES_A_MIRAR; $i++) {
            $e = self::eclipseDeLunacion($desde + $i * $paso, $astro);
            if ($e !== null && ($paso > 0 ? $e['jd'] >= $jd : $e['jd'] < $jd)) {
                return $e['jd'] >= Calendario::jdMinimo() && $e['jd'] <= Calendario::jdMaximo() ? $e : null;
            }
        }
        return null;
    }

    /** @return array{anterior: Eclipse|null, siguiente: Eclipse|null} */
    private static function cercanos(float $jd, string $astro): array
    {
        $medio = $astro === 'sol' ? 0.0 : 0.5;
        $k = floor(($jd - self::LUNA_NUEVA_CERO) / self::MES_SINODICO - $medio) + $medio;
        return ['anterior' => self::buscar($astro, $k + 1, -1, $jd), 'siguiente' => self::buscar($astro, $k - 1, 1, $jd)];
    }

    /**
     * El eclipse de Sol y el de Luna anteriores y siguientes a un instante; null el que cae fuera del rango de las tablas.
     *
     * @return array<string, array{anterior: Eclipse|null, siguiente: Eclipse|null}>
     */
    public static function eclipsesCercanos(float $jdUT): array
    {
        Calendario::comprobarDiaJulianoEnRango($jdUT);
        return ['sol' => self::cercanos($jdUT, 'sol'), 'luna' => self::cercanos($jdUT, 'luna')];
    }
}
