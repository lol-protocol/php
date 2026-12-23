<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Esperanza.php';
require_once __DIR__ . '/Ajuste.php';
require_once __DIR__ . '/Lectura.php';
require_once __DIR__ . '/Modelo.php';
require_once __DIR__ . '/Tablas.php';

use InvalidArgumentException;

/**
 * El perfil de supervivencia de una década (el modelo log-cuadrático desde e0 y 5q0) y la supervivencia desde una edad.
 */
final class Perfiles
{
    private ?Ajuste $ajuste = null;

    /** @var array<string, array{list<float>, list<float>}|null> */
    private array $perfiles = [];

    public function __construct(private readonly Tablas $tablas)
    {
    }

    /**
     * El perfil de esa década y la supervivencia a `$desdeEdad`, o null si no hay datos o nadie llegaba vivo a esa edad.
     *
     * @return array{array{list<float>, list<float>}, float}|null
     */
    public function perfilDesde(string $codigo, int $anio, float $desdeEdad, string $sexo): ?array
    {
        $perfil = $this->perfil($codigo, $anio, $sexo);
        if ($perfil === null) {
            return null;
        }
        $base = Lectura::supervivenciaEn($perfil[0], $desdeEdad);

        return $base > 0 ? [$perfil, $base] : null;
    }

    /** @return array{list<float>, list<float>}|null */
    public function perfil(string $codigo, int $anio, string $sexo): ?array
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
            $this->ajuste ??= new Ajuste(new Modelo($this->tablas->carpetaDeDatos));
            $this->perfiles[$clave] = $l5 === null ? null : $this->ajuste->perfil((1 - $l5) * 1000, $e0, $sexo);
        }

        return $this->perfiles[$clave];
    }
}
