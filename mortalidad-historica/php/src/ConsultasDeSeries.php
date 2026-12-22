<?php

declare(strict_types=1);

namespace MortalidadHistorica;

/**
 * Las consultas públicas de Mortalidad sobre las series de Londres y de Inglaterra: cada una delega en la clase interna del tema. Las
 * instancias las arma el constructor de Mortalidad.
 */
trait ConsultasDeSeries
{
    private Londres $londres;

    private Inglaterra $inglaterra;

    /**
     * Muertes en Londres ese año (1629-1902), de las Bills of Mortality y los registros que las siguieron:
     * ['totales' => int, 'viruela' => int], o null si el año falta (hay huecos). Es la ciudad, no el país.
     *
     * @return array{totales: int, viruela: int}|null
     */
    public function muertesLondres(int $anio): ?array
    {
        return $this->londres->muertesLondres($anio);
    }

    /**
     * Cuántas veces las muertes totales de ese año superan a las de sus vecinos (mediana de ±`$ventana` años).
     * Null si el año falta o hay menos de 4 vecinos con dato.
     */
    public function excesoDeMuertesLondres(int $anio, int $ventana = 5): ?float
    {
        return $this->londres->excesoDeMuertesLondres($anio, $ventana);
    }

    /**
     * Tasas brutas de natalidad y mortalidad (por mil) de Inglaterra y Gales, de 1541 a 2015 (Wrigley y Schofield, y
     * después el registro civil). Hasta 1861 hay un punto cada cinco años, que resume el quinquenio. Null si ese año
     * no tiene punto.
     *
     * @return array{natalidad: float, mortalidad: float}|null
     */
    public function tasasInglaterra(int $anio): ?array
    {
        return $this->inglaterra->tasasInglaterra($anio);
    }

    /**
     * Cuántas veces la tasa de mortalidad de ese punto supera a la de los `$vecinos` puntos de cada lado (mediana). Los
     * vecinos se cuentan en puntos de la serie, no en años. Null si el año no tiene punto o hay menos de 4 vecinos.
     */
    public function excesoDeMortalidadInglaterra(int $anio, int $vecinos = 2): ?float
    {
        return $this->inglaterra->excesoDeMortalidadInglaterra($anio, $vecinos);
    }

    /**
     * Los puntos de la serie de Inglaterra cuyo exceso de mortalidad llega a `$umbral`, en orden. Hasta 1861 la serie es
     * quinquenal: sirve para ver épocas, no para fechar un brote.
     *
     * @return list<array{anio: int, exceso: float}>
     */
    public function aniosDeMortalidadAnormalInglaterra(float $umbral = 1.15): array
    {
        return $this->inglaterra->aniosDeMortalidadAnormalInglaterra($umbral);
    }
}
