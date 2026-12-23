<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;

/**
 * Lleva a términos cada unidad de búsqueda de un libro, arma con ellos sus índices y saca sus temas (las palabras más
 * repetidas). En un libro largo es lo que más cuesta de armar, así que pasa por CacheDeTerminos.
 *
 * @phpstan-import-type Pasaje from Libro
 */
final class PreparadorDeTerminos
{
    /**
     * Los temas y los índices de un libro. No cambian mientras no cambien el texto ni el código que los arma: con $cache se
     * guardan, y la siguiente vez se leen.
     *
     * @param list<Pasaje> $unidades lo que se busca: párrafos o ventanas
     * @return array{temas:list<string>, indice:Indice, texto:Indice|null} en «indice», con el título del capítulo sumado a cada
     *         unidad si los ajustes lo piden; en «texto», sin él, y solo para la búsqueda en dos pasos
     */
    public static function preparar(Libro $libro, array $unidades, Idioma $idioma, AjustesDeBusqueda $ajustes, ?CacheDeTerminos $cache): array
    {
        $clave = $cache !== null && count($unidades) >= CacheDeTerminos::MIN_UNIDADES
            ? $cache->clave($idioma, $ajustes, $unidades)
            : null;
        if ($cache !== null && $clave !== null) {
            $guardado = $cache->leer($clave, count($unidades));
            if ($guardado !== null) {
                return $guardado;
            }
        }
        // Uno por uno y sin juntarlos en un array: los términos de un libro largo en chino ocupan cientos de MB.
        $texto = new Indice((static function () use ($unidades, $idioma): \Generator {
            foreach ($unidades as $unidad) {
                yield $idioma->terminos($unidad['texto']);
            }
        })());
        $indice = !$ajustes->titulo ? $texto : new Indice((static function () use ($unidades, $idioma, $texto): \Generator {
            foreach ($unidades as $i => $unidad) {
                $titulo = (string) preg_replace('/^[^:：]*[:：]\s*/u', '', $unidad['capitulo']);
                yield array_merge($texto->datos()->terminosDe($i), $idioma->terminos($titulo));
            }
        })());
        $preparado = ['temas' => self::temas($libro, $idioma), 'indice' => $indice, 'texto' => $ajustes->dosPasos ? $texto : null];
        if ($cache !== null && $clave !== null) {
            $cache->guardar($clave, $preparado);
        }
        return $preparado;
    }

    /**
     * Las cinco palabras más repetidas del libro, cada una en la forma escrita que más se usa (no su raíz).
     *
     * @return list<string>
     */
    private static function temas(Libro $libro, Idioma $idioma): array
    {
        $cuenta = [];
        $escritas = [];
        foreach ($libro->pasajes as $pasaje) {
            foreach ($idioma->formas($pasaje['texto']) as [$palabra, $escrita]) {
                // En chino y japonés, los pares de caracteres (los de uno solo no dicen nada).
                if ($idioma->escritura === 'cjk' && mb_strlen($palabra) < 2) {
                    continue;
                }
                $cuenta[$palabra] = ($cuenta[$palabra] ?? 0) + 1;
                // Solo las formas distintas de la palabra: casi siempre son la misma, y las demás se sacan restando.
                if ($escrita !== (string) $palabra) {
                    $escritas[$palabra][$escrita] = ($escritas[$palabra][$escrita] ?? 0) + 1;
                }
            }
        }
        $pares = [];
        foreach ($cuenta as $palabra => $veces) {
            $pares[] = [$veces, (string) $palabra];
        }
        unset($cuenta);
        usort($pares, static fn (array $a, array $b): int => ($b[0] <=> $a[0]) ?: strcmp($a[1], $b[1]));
        return array_map(static function (array $par) use ($escritas): string {
            [$veces, $palabra] = $par;
            $formas = $escritas[$palabra] ?? [];
            $iguales = $veces - array_sum($formas);
            if ($iguales > 0) {
                $formas[$palabra] = $iguales;
            }
            // La más usada; a igual uso, la primera por orden alfabético.
            uksort($formas, static fn (int|string $a, int|string $b): int => ($formas[$b] <=> $formas[$a]) ?: strcmp((string) $a, (string) $b));
            return (string) array_key_first($formas);
        }, array_slice($pares, 0, 5));
    }
}
