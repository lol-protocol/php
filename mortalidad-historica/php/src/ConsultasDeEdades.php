<?php

declare(strict_types=1);

namespace MortalidadHistorica;

/**
 * Las consultas públicas de Mortalidad sobre las edades de muerte de una población: cada una delega en la clase interna del tema. Las
 * instancias las arma el constructor de Mortalidad.
 */
trait ConsultasDeEdades
{
    private EdadesDeMuerte $edades;

    /**
     * Probabilidad (0 a 1) de que un recién nacido de esa década y ese país llegue con vida a `$edad` (0 a 110). Null si no
     * hay datos (hacen falta la esperanza al nacer y la mortalidad de 0 a 5 años de la década). Estadística de población
     * por país y década, modelada: no dice nada de una persona ni de una familia.
     */
    public function probabilidadDeLlegarA(string $codigo, int $anio, float $edad, string $sexo = 'T'): ?float
    {
        return $this->edades->probabilidadDeLlegarA($codigo, $anio, $edad, $sexo);
    }

    /** Cuántos de `$nacidos` niños llegaban en promedio a `$edad`: un valor esperado de la población, no lo que pasó en una familia. */
    public function supervivientesEsperados(string $codigo, int $anio, int $nacidos, float $edad, string $sexo = 'T'): ?float
    {
        return $this->edades->supervivientesEsperados($codigo, $anio, $nacidos, $edad, $sexo);
    }

    /** De quienes llegaban a `$desdeEdad`, la fracción (0 a 1) que moría antes de cumplir `$edad` en esa década. */
    public function fraccionDeMuertesAntesDe(string $codigo, int $anio, float $edad, float $desdeEdad = 0, string $sexo = 'T'): ?float
    {
        return $this->edades->fraccionDeMuertesAntesDe($codigo, $anio, $edad, $desdeEdad, $sexo);
    }

    /** La edad por debajo de la cual había muerto la fracción `$p` (0 < p < 1) de quienes llegaban a `$desdeEdad`; como mucho 110. */
    public function edadDeMuertePercentil(string $codigo, int $anio, float $p, float $desdeEdad = 0, string $sexo = 'T'): ?float
    {
        return $this->edades->edadDeMuertePercentil($codigo, $anio, $p, $desdeEdad, $sexo);
    }

    /**
     * ['p10', 'p25', 'p50', 'p75', 'p90']: las edades por debajo de las cuales moría el 10, 25, 50, 75 y 90 % de quienes
     * llegaban a `$desdeEdad`. De p10 a p90 está el 80 % central de las muertes. Null si no hay datos.
     *
     * @return array<string, float>|null
     */
    public function edadesDeMuerteComunes(string $codigo, int $anio, float $desdeEdad = 0, string $sexo = 'T'): ?array
    {
        return $this->edades->edadesDeMuerteComunes($codigo, $anio, $desdeEdad, $sexo);
    }
}
