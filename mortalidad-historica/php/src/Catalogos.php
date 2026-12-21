<?php

declare(strict_types=1);

namespace MortalidadHistorica;

require_once __DIR__ . '/Tablas.php';

use InvalidArgumentException;

/**
 * Causas de defunción, regiones, epidemias y registro civil: lo que hay detrás de las consultas de catálogo de Mortalidad.
 */
final class Catalogos
{
    public const IDIOMAS = [
        'spa', 'eng', 'por', 'fra', 'ita', 'deu', 'lat', 'nld', 'swe', 'dan',
        'pol', 'rus', 'ukr', 'ces', 'ell', 'tur', 'ara', 'heb', 'zho', 'jpn',
    ];

    public const REGIONES = ['África', 'América', 'Asia', 'Europa', 'Oceanía'];

    private const ORDEN_CONFIANZA = ['alta' => 0, 'media' => 1, 'baja' => 2];

    public function __construct(private readonly Tablas $tablas)
    {
    }

    /**
     * Forma para comparar términos: sin tildes ni diacríticos, en minúsculas y con espacios simples. Es la
     * misma que `normalizar` de textos.py.
     */
    public static function normalizar(string $texto): string
    {
        $plegado = mb_convert_case($texto, MB_CASE_FOLD, 'UTF-8');
        $descompuesto = \Normalizer::normalize($plegado, \Normalizer::FORM_D);
        if ($descompuesto === false) {
            throw new InvalidArgumentException('El texto no es UTF-8 válido.');
        }
        $sinMarcas = preg_replace('/\p{Mn}/u', '', $descompuesto);
        $compuesto = \Normalizer::normalize($sinMarcas ?? '', \Normalizer::FORM_C);
        $palabras = preg_split('/\s+/u', (string) $compuesto, -1, PREG_SPLIT_NO_EMPTY);

        return implode(' ', $palabras === false ? [] : $palabras);
    }

    /**
     * Ver Mortalidad::causaModerna().
     *
     * @return list<array{causa_id: string, nombre: string, cie10: list<string>, confianza: string, nota: string}>
     */
    public function causaModerna(string $termino, string $idioma): array
    {
        if (!in_array($idioma, self::IDIOMAS, true)) {
            throw new InvalidArgumentException("idioma «{$idioma}»: debe ser un código ISO 639-3 de " . implode(', ', self::IDIOMAS));
        }
        $modernas = [];
        foreach ($this->tablas->filas('causas_modernas') as $c) {
            $modernas[$c['id']] = $c;
        }
        $clave = self::normalizar($termino);
        $encontradas = [];
        foreach ($this->tablas->filas('causas_historicas') as $f) {
            if ($f['idioma'] === $idioma && self::normalizar($f['termino']) === $clave) {
                $m = $modernas[$f['causa_id']];
                $encontradas[] = [
                    'causa_id' => $f['causa_id'],
                    'nombre' => $m['nombre_spa'],
                    'cie10' => explode(';', $m['cie10']),
                    'confianza' => $f['confianza'],
                    'nota' => $f['nota'],
                ];
            }
        }
        usort($encontradas, fn (array $a, array $b): int => [self::ORDEN_CONFIANZA[$a['confianza']], $a['nombre']] <=> [self::ORDEN_CONFIANZA[$b['confianza']], $b['nombre']]);

        return $encontradas;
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
