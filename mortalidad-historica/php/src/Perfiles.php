<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Esperanza.php';
require_once __DIR__ . '/Modelo.php';
require_once __DIR__ . '/Tablas.php';

use InvalidArgumentException;

/**
 * Perfil de supervivencia de una década (el modelo log-cuadrático desde e0 y 5q0): probabilidades, supervivientes esperados y edades de muerte.
 */
final class Perfiles
{
    private ?Modelo $modelo = null;

    /** @var array<string, array{list<float>, list<float>}|null> */
    private array $perfiles = [];

    public function __construct(private readonly Tablas $tablas)
    {
    }

    /**
     * Ver Mortalidad::probabilidadDeLlegarA().
     */
    public function probabilidadDeLlegarA(string $codigo, int $anio, float $edad, string $sexo = 'T'): ?float
    {
        $perfil = $this->perfil($codigo, $anio, $sexo);

        return $perfil === null ? null : Modelo::supervivenciaEn($perfil[0], $edad);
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
        $encontrado = $this->perfilDesde($codigo, $anio, $desdeEdad, $sexo);
        if ($encontrado === null) {
            return null;
        }
        [$perfil, $base] = $encontrado;

        return $base <= 0 ? null : 1 - Modelo::supervivenciaEn($perfil[0], $edad) / $base;
    }

    /** Ver Mortalidad::edadDeMuertePercentil(). */
    public function edadDeMuertePercentil(string $codigo, int $anio, float $p, float $desdeEdad = 0, string $sexo = 'T'): ?float
    {
        if (!($p > 0 && $p < 1)) {
            throw new InvalidArgumentException("p fuera de (0, 1): $p");
        }
        $encontrado = $this->perfilDesde($codigo, $anio, $desdeEdad, $sexo);
        if ($encontrado === null) {
            return null;
        }
        [$perfil, $base] = $encontrado;

        return $base <= 0 ? null : Modelo::edadDeSupervivencia($perfil[0], $base * (1 - $p));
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

    /**
     * El perfil de esa década y la supervivencia a `$desdeEdad`, o null si no hay datos.
     *
     * @return array{array{list<float>, list<float>}, float}|null
     */
    private function perfilDesde(string $codigo, int $anio, float $desdeEdad, string $sexo): ?array
    {
        $perfil = $this->perfil($codigo, $anio, $sexo);

        return $perfil === null ? null : [$perfil, Modelo::supervivenciaEn($perfil[0], $desdeEdad)];
    }

    /** @return array{list<float>, list<float>}|null */
    private function perfil(string $codigo, int $anio, string $sexo): ?array
    {
        Esperanza::comprobarSexo($sexo);
        $periodos = $this->tablas->periodosDeEsperanza();
        $desde = null;
        $e0 = null;
        foreach ($periodos["$codigo|$sexo|0"] ?? [] as [$d, $h, $esperanza]) {
            if ($d <= $anio && $anio <= $h) {
                $desde = $d;
                $e0 = $esperanza;
                break;
            }
        }
        if ($desde === null || $e0 === null) {
            return null;
        }
        $clave = "$codigo|$sexo|$desde";
        if (!array_key_exists($clave, $this->perfiles)) {
            $l5 = null;
            foreach ($periodos["$codigo|T|5"] ?? [] as [$d, , , $supervivencia]) {
                if ($d === $desde) {
                    $l5 = $supervivencia;
                    break;
                }
            }
            $this->modelo ??= new Modelo($this->tablas->carpetaDeDatos);
            $this->perfiles[$clave] = $l5 === null ? null : $this->modelo->perfil((1 - $l5) * 1000, $e0, $sexo);
        }

        return $this->perfiles[$clave];
    }
}
