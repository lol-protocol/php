<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;

/**
 * Lleva a términos cada unidad de búsqueda de un libro y saca sus temas (las palabras más repetidas). En un libro
 * largo es lo que más cuesta de armar, así que pasa por CacheDeTerminos.
 *
 * @phpstan-import-type Pasaje from Libro
 */
final class PreparadorDeTerminos
{
    /**
     * Lo que más cuesta de armar en un libro largo (llevar a términos cada oración, y contar las palabras para los temas) y no
     * cambia mientras no cambien el texto ni el código que lo normaliza: con $cache se guarda y la siguiente vez se lee.
     *
     * @param list<Pasaje> $unidades lo que se busca: párrafos o ventanas
     * @return array{temas:list<string>, texto:list<list<string>>, indice:list<list<string>>}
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
        $cuenta = [];
        $escritas = [];
        foreach ($libro->pasajes as $pasaje) {
            // Para mostrar los temas se cuenta la palabra tal como está escrita, no su raíz.
            foreach ($idioma->formas($pasaje['texto']) as [$palabra, $escrita]) {
                // En chino y japonés, los pares de caracteres (los de uno solo no dicen nada).
                if ($idioma->escritura === 'cjk' && mb_strlen($palabra) < 2) {
                    continue;
                }
                $cuenta[$palabra] = ($cuenta[$palabra] ?? 0) + 1;
                $escritas[$palabra][$escrita] = ($escritas[$palabra][$escrita] ?? 0) + 1;
            }
        }

        $terminosTexto = $terminosIndice = [];
        foreach ($unidades as $unidad) {
            $t = $idioma->terminos($unidad['texto']);
            $terminosTexto[] = $t;
            $terminosIndice[] = $ajustes->titulo
                ? array_merge($t, $idioma->terminos((string) preg_replace('/^[^:：]*[:：]\s*/u', '', $unidad['capitulo'])))
                : $t;
        }

        $pares = [];
        foreach ($cuenta as $t => $c) {
            $pares[] = ['termino' => (string) $t, 'veces' => $c];
        }
        usort($pares, static fn (array $a, array $b): int => ($b['veces'] <=> $a['veces'])
            ?: strcmp($a['termino'], $b['termino']));
        $temas = array_map(static function (array $p) use ($escritas): string {
            // Se muestra la forma escrita más usada (a igual uso, la primera por orden alfabético).
            $formas = $escritas[$p['termino']];
            uksort($formas, static fn (string $a, string $b): int => ($formas[$b] <=> $formas[$a]) ?: strcmp($a, $b));
            return (string) array_key_first($formas);
        }, array_slice($pares, 0, 5));
        $preparado = ['temas' => $temas, 'texto' => $terminosTexto, 'indice' => $terminosIndice];
        if ($cache !== null && $clave !== null) {
            $cache->guardar($clave, $preparado);
        }
        return $preparado;
    }
}
