<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

/** Las lunas nuevas y llenas más cercanas a un instante: la Luna a 0° o a 180° del Sol. Port de js/nucleo/lunas-cercanas.js. */
final class LunasCercanas
{
    /** Lo que la Luna se separa del Sol, en grados por día: de media y en su momento más lento. */
    private const GRADOS_POR_DIA = 12.19;
    private const GRADOS_POR_DIA_MINIMO = 10.8;

    private static function elongacion(float $jd): float
    {
        $longitudes = Posiciones::longitudes($jd);
        return Matematicas::normalizarGrados($longitudes['luna'] - $longitudes['sol']);
    }

    /** Cuántas horas puede fallar el instante, por la incertidumbre declarada del Sol y de la Luna. */
    private static function margenEnHoras(float $jd): float
    {
        return (Zodiaco::incertidumbre('sol', $jd) + Zodiaco::incertidumbre('luna', $jd)) / self::GRADOS_POR_DIA_MINIMO * 24;
    }

    /** @return array{jd: float, margen_horas: float}|null */
    private static function lunaEn(float $objetivo, float $jdAproximado): ?array
    {
        $jd = Busqueda::instanteDelAngulo(self::elongacion(...), $objetivo, $jdAproximado, self::GRADOS_POR_DIA);
        return $jd === null ? null : ['jd' => $jd, 'margen_horas' => self::margenEnHoras($jd)];
    }

    /** @return array{anterior: array{jd: float, margen_horas: float}|null, siguiente: array{jd: float, margen_horas: float}|null} */
    private static function anteriorYSiguiente(float $jdUT, float $objetivo): array
    {
        $recorrido = Matematicas::normalizarGrados(self::elongacion($jdUT) - $objetivo);
        return [
            'anterior' => self::lunaEn($objetivo, $jdUT - $recorrido / self::GRADOS_POR_DIA),
            'siguiente' => self::lunaEn($objetivo, $jdUT + (360 - $recorrido) / self::GRADOS_POR_DIA),
        ];
    }

    /**
     * La luna nueva y la luna llena anteriores y siguientes a un instante; null la que cae fuera del rango de las tablas (el
     * primer y el último mes).
     *
     * @return array<string, array{anterior: array{jd: float, margen_horas: float}|null, siguiente: array{jd: float, margen_horas: float}|null}>
     */
    public static function lunasCercanas(float $jdUT): array
    {
        Calendario::comprobarDiaJulianoEnRango($jdUT);
        return ['nueva' => self::anteriorYSiguiente($jdUT, 0), 'llena' => self::anteriorYSiguiente($jdUT, 180)];
    }
}
