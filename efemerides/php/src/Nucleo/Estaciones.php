<?php

declare(strict_types=1);

namespace Efemerides\Nucleo;

use InvalidArgumentException;

/** Los solsticios y equinoccios de un año: el Sol a 0°, 90°, 180° y 270° de longitud. Port de js/nucleo/estaciones.js. */
final class Estaciones
{
    /** Lo que avanza el Sol, en grados por día: de media y en su momento más lento. */
    private const GRADOS_POR_DIA = 0.98565;
    private const GRADOS_POR_DIA_MINIMO = 0.95;
    /** Por la longitud del Sol: 0°, 90°, 180° y 270°. Sin «primavera» ni «invierno», que dependen del hemisferio. */
    private const ESTACIONES = ['equinoccio_marzo', 'solsticio_junio', 'equinoccio_septiembre', 'solsticio_diciembre'];

    private static function longitudDelSol(float $jd): float
    {
        return Posiciones::longitudes($jd)['sol'];
    }

    /**
     * Los solsticios y equinoccios de un año (astronómico) de un calendario, en orden. El año empieza el 1 de enero, en la hora
     * local que dice `$zona`. Casi siempre son cuatro; en el juliano, que se atrasa respecto al Sol, un solsticio puede pasar
     * de diciembre a enero, y ese año salen tres o cinco.
     *
     * @return list<array{id: string, jd: float, margen_horas: float}>
     */
    public static function estacionesDelAnio(int $anio, string $calendario, float $zona = 0.0): array
    {
        if (!is_finite($zona) || $zona < -14 || $zona > 14) {
            throw new InvalidArgumentException('zona debe estar entre -14 y 14 horas');
        }
        $inicio = Calendario::validarFecha($anio, 1, 1, $calendario) - $zona / 24;
        $fin = Calendario::diaJuliano($anio + 1, 1, 1, $calendario) - $zona / 24;
        $estaciones = [];
        $cuarto = (int) floor(self::longitudDelSol($inicio) / 90) + 1;
        $jd = $inicio;
        while (true) {
            $objetivo = ($cuarto % 4) * 90;
            $aproximado = $jd + Matematicas::normalizarGrados($objetivo - self::longitudDelSol($jd)) / self::GRADOS_POR_DIA;
            $jd = Busqueda::instanteDelAngulo(self::longitudDelSol(...), $objetivo, $aproximado, self::GRADOS_POR_DIA);
            if ($jd === null || $jd >= $fin) {
                return $estaciones;
            }
            $margen = Zodiaco::incertidumbre('sol', $jd) / self::GRADOS_POR_DIA_MINIMO * 24;
            $estaciones[] = ['id' => self::ESTACIONES[$cuarto % 4], 'jd' => $jd, 'margen_horas' => $margen];
            $cuarto++;
        }
    }
}
