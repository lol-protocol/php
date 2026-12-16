<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/**
 * Las posiciones de los cuerpos en un instante: las longitudes de todos, su signo y grado, el margen al límite del signo, la
 * fase de la Luna y los signos por los que pasa cada cuerpo en un día.
 */
final class Posiciones
{
    /**
     * Las longitudes eclípticas tropicales (0 a 360°) del Sol, la Luna y los siete planetas en un día juliano en tiempo
     * universal. Son geocéntricas y aparentes, salvo la nutación y la aberración (menos de 0,01°).
     *
     * @return array<string, float>
     */
    public static function longitudes(float $jdUT): array
    {
        Calendario::comprobarDiaJulianoEnRango($jdUT);
        $t = ($jdUT + Tiempo::deltaT($jdUT) / 86400 - Constantes::J2000) / Constantes::DIAS_POR_SIGLO;
        $delSolYPlanetas = Planetas::longitudesDeSolYPlanetas($t);
        $resultado = ['sol' => $delSolYPlanetas['sol'], 'luna' => Luna::longitudLuna($t)];
        foreach (Constantes::PLANETAS as $planeta) {
            $resultado[$planeta] = $delSolYPlanetas[$planeta];
        }
        return $resultado;
    }

    /**
     * Todo para un instante (día juliano en UT): longitud, signo y grado de cada cuerpo, y la fase de la Luna. Cada cuerpo
     * trae además qué tan cerca está del límite de su signo («margen_grados», y el «signo_vecino» al otro lado) y «dudoso»:
     * verdadero si ese margen es menor que la incertidumbre del cálculo, o sea, si el signo real podría ser el vecino.
     *
     * @return array{jd: float, sistema: string, cuerpos: array<string, array{longitud: float, signo: string, grado: float, margen_grados: float, signo_vecino: string, incertidumbre_grados: float, dudoso: bool}>, luna: array{fase: string, elongacion: float, iluminacion: float}}
     */
    public static function posiciones(float $jdUT, string $sistema = 'tropical'): array
    {
        Validacion::comprobarSistema($sistema);
        $tropicales = self::longitudes($jdUT);
        $cuerpos = [];
        foreach (Modelo::cuerpos() as $cuerpo) {
            $signo = Zodiaco::signoDeLongitud($tropicales[$cuerpo], $sistema, $jdUT);
            $longitudMostrada = Zodiaco::longitudEnZodiaco($tropicales[$cuerpo], $sistema, $jdUT);
            $limite = Zodiaco::margenDeSigno($longitudMostrada);
            $incertidumbre = Zodiaco::incertidumbre($cuerpo, $jdUT);
            $cuerpos[$cuerpo] = [
                'longitud' => $longitudMostrada,
                'signo' => $signo['signo'],
                'grado' => $signo['grado'],
                'margen_grados' => $limite['margen'],
                'signo_vecino' => $limite['vecino'],
                'incertidumbre_grados' => $incertidumbre,
                'dudoso' => $limite['margen'] < $incertidumbre,
            ];
        }
        return ['jd' => $jdUT, 'sistema' => $sistema, 'cuerpos' => $cuerpos, 'luna' => Luna::faseLunar($tropicales['sol'], $tropicales['luna'])];
    }

    /**
     * Los signos por los que pasa cada cuerpo entre dos instantes, en orden de aparición, mirando cada hora. No basta
     * comparar el principio con el final: un planeta que cruza el límite de un signo y retrocede el mismo día (movimiento
     * retrógrado en la cúspide) empieza y termina en el mismo signo, pero estuvo en el otro.
     *
     * @return array<string, list<string>>
     */
    public static function signosDelDia(float $jdInicio, string $sistema): array
    {
        $signos = [];
        foreach (Modelo::cuerpos() as $cuerpo) {
            $signos[$cuerpo] = [];
        }
        for ($hora = 0; $hora <= 24; $hora++) {
            $jd = $hora === 24 ? $jdInicio + 1 - 1e-9 : $jdInicio + $hora / 24;
            $tropicales = self::longitudes($jd);
            foreach (Modelo::cuerpos() as $cuerpo) {
                $signo = Zodiaco::signoDeLongitud($tropicales[$cuerpo], $sistema, $jd)['signo'];
                if (!in_array($signo, $signos[$cuerpo], true)) {
                    $signos[$cuerpo][] = $signo;
                }
            }
        }
        return $signos;
    }
}
