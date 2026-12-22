<?php

declare(strict_types=1);

namespace MortalidadHistorica;

use InvalidArgumentException;

require_once __DIR__ . '/Lectura.php';
require_once __DIR__ . '/Perfiles.php';

/**
 * Edades de muerte y supervivencia de una población, por país y década (consultas_perfil.py). Solo reciben país, año,
 * sexo y edades o cantidades: nada de una persona ni de una familia.
 */
final class EdadesDeMuerte
{
    public function __construct(private readonly Perfiles $perfiles)
    {
    }

    /**
     * Ver Mortalidad::probabilidadDeLlegarA().
     */
    public function probabilidadDeLlegarA(string $codigo, int $anio, float $edad, string $sexo = 'T'): ?float
    {
        $perfil = $this->perfiles->perfil($codigo, $anio, $sexo);

        return $perfil === null ? null : Lectura::supervivenciaEn($perfil[0], $edad);
    }

    /** Ver Mortalidad::supervivientesEsperados(). */
    public function supervivientesEsperados(string $codigo, int $anio, int $nacidos, float $edad, string $sexo = 'T'): ?float
    {
        if ($nacidos < 0) {
            throw new InvalidArgumentException("nacidos no puede ser negativo: $nacidos");
        }
        $probabilidad = $this->probabilidadDeLlegarA($codigo, $anio, $edad, $sexo);

        return $probabilidad === null ? null : $nacidos * $probabilidad;
    }

    /** Ver Mortalidad::fraccionDeMuertesAntesDe(). */
    public function fraccionDeMuertesAntesDe(string $codigo, int $anio, float $edad, float $desdeEdad = 0, string $sexo = 'T'): ?float
    {
        if ($edad < $desdeEdad) {
            throw new InvalidArgumentException("edad ($edad) menor que desdeEdad ($desdeEdad)");
        }
        $encontrado = $this->perfiles->perfilDesde($codigo, $anio, $desdeEdad, $sexo);
        if ($encontrado === null) {
            return null;
        }
        [$perfil, $base] = $encontrado;

        return $base <= 0 ? null : 1 - Lectura::supervivenciaEn($perfil[0], $edad) / $base;
    }

    /** Ver Mortalidad::edadDeMuertePercentil(). */
    public function edadDeMuertePercentil(string $codigo, int $anio, float $p, float $desdeEdad = 0, string $sexo = 'T'): ?float
    {
        if (!($p > 0 && $p < 1)) {
            throw new InvalidArgumentException("p fuera de (0, 1): $p");
        }
        $encontrado = $this->perfiles->perfilDesde($codigo, $anio, $desdeEdad, $sexo);
        if ($encontrado === null) {
            return null;
        }
        [$perfil, $base] = $encontrado;

        return $base <= 0 ? null : Lectura::edadDeSupervivencia($perfil[0], $base * (1 - $p));
    }

    /**
     * Ver Mortalidad::edadesDeMuerteComunes().
     *
     * @return array<string, float>|null
     */
    public function edadesDeMuerteComunes(string $codigo, int $anio, float $desdeEdad = 0, string $sexo = 'T'): ?array
    {
        $edades = [];
        foreach ([10, 25, 50, 75, 90] as $n) {
            $edad = $this->edadDeMuertePercentil($codigo, $anio, $n / 100, $desdeEdad, $sexo);
            if ($edad === null) {
                return null;
            }
            $edades["p$n"] = $edad;
        }

        return $edades;
    }
}
