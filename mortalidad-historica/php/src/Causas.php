<?php

declare(strict_types=1);

namespace MortalidadHistorica;

use InvalidArgumentException;

require_once __DIR__ . '/Tablas.php';

/**
 * Las causas de defunción históricas y sus causas modernas (consultas_causas.py), y la forma de comparar términos.
 */
final class Causas
{
    public const IDIOMAS = [
        'spa', 'eng', 'por', 'fra', 'ita', 'deu', 'lat', 'nld', 'swe', 'dan',
        'pol', 'rus', 'ukr', 'ces', 'ell', 'tur', 'ara', 'heb', 'zho', 'jpn',
    ];

    private const ORDEN_CONFIANZA = ['alta' => 0, 'media' => 1, 'baja' => 2];

    /**
     * Las causas de cada término normalizado, por idioma: se arma la de un idioma la primera vez que se consulta.
     *
     * @var array<string, array<string, list<array{causa_id: string, nombre: string, cie10: list<string>, confianza: string, nota: string}>>>
     */
    private array $porTermino = [];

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
        $this->porTermino[$idioma] ??= $this->causasPorTermino($idioma);

        return $this->porTermino[$idioma][self::normalizar($termino)] ?? [];
    }

    /** @return array<string, list<array{causa_id: string, nombre: string, cie10: list<string>, confianza: string, nota: string}>> */
    private function causasPorTermino(string $idioma): array
    {
        $modernas = $this->tablas->causasModernasPorId();
        $causas = [];
        foreach ($this->tablas->filas('causas_historicas') as $fila) {
            if ($fila['idioma'] === $idioma) {
                $moderna = $modernas[$fila['causa_id']];
                $causas[self::normalizar($fila['termino'])][] = [
                    'causa_id' => $fila['causa_id'],
                    'nombre' => $moderna['nombre_spa'],
                    'cie10' => explode(';', $moderna['cie10']),
                    'confianza' => $fila['confianza'],
                    'nota' => $fila['nota'],
                ];
            }
        }
        foreach ($causas as &$encontradas) {
            usort($encontradas, fn (array $a, array $b): int => [self::ORDEN_CONFIANZA[$a['confianza']], $a['nombre']] <=> [self::ORDEN_CONFIANZA[$b['confianza']], $b['nombre']]);
        }

        return $causas;
    }
}
