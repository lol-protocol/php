<?php

declare(strict_types=1);

namespace MortalidadHistorica;

use InvalidArgumentException;

require_once __DIR__ . '/Tablas.php';

/**
 * Las regiones, las epidemias y los hitos del registro civil (consultas_causas.py).
 */
final class Epidemias
{
    public const REGIONES = ['África', 'América', 'Asia', 'Europa', 'Oceanía'];

    public function __construct(private readonly Tablas $tablas)
    {
    }

    /** Ver Mortalidad::regionDe(). */
    public function regionDe(string $pais): ?string
    {
        foreach ($this->tablas->filas('paises') as $f) {
            if ($f['codigo'] === $pais) {
                return $f['region'];
            }
        }

        return null;
    }

    /**
     * Ver Mortalidad::epidemiasEn().
     *
     * @return list<array<string, mixed>>
     */
    public function epidemiasEn(int $anio, ?string $region = null, ?string $pais = null): array
    {
        if ($region !== null && !in_array($region, self::REGIONES, true)) {
            throw new InvalidArgumentException("región «{$region}»: debe ser una de " . implode(', ', self::REGIONES));
        }
        $regionDelPais = null;
        if ($pais !== null) {
            $regionDelPais = $this->regionDe($pais);
            if ($regionDelPais === null) {
                throw new InvalidArgumentException("país «{$pais}»: no está en paises.csv (ISO alfa-2 en mayúsculas)");
            }
        }
        $resultado = [];
        foreach ($this->tablas->filas('epidemias') as $f) {
            $desde = (int) $f['desde'];
            $hasta = $f['hasta'] === '' ? null : (int) $f['hasta'];
            $regiones = explode(';', $f['regiones']);
            $paises = array_values(array_filter(explode(';', $f['paises']), fn (string $c): bool => $c !== ''));
            if (!($desde <= $anio && ($hasta === null || $anio <= $hasta))) {
                continue;
            }
            if ($region !== null && !in_array($region, $regiones, true)) {
                continue;
            }
            if ($pais !== null && !(in_array($pais, $paises, true) || ($paises === [] && in_array($regionDelPais, $regiones, true)))) {
                continue;
            }
            $resultado[] = ['regiones' => $regiones, 'paises' => $paises] + $f;
        }
        usort($resultado, fn (array $a, array $b): int => [(int) $a['desde'], $a['id']] <=> [(int) $b['desde'], $b['id']]);

        return $resultado;
    }

    /**
     * Ver Mortalidad::hitosDe().
     *
     * @return list<array<string, string>>
     */
    public function hitosDe(string $codigo): array
    {
        $hitos = array_values(array_filter($this->tablas->filas('hitos_registro'), fn (array $f): bool => $f['codigo'] === $codigo));
        usort($hitos, fn (array $a, array $b): int => (int) $a['desde'] <=> (int) $b['desde']);

        return $hitos;
    }
}
