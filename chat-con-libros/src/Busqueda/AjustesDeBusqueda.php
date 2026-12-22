<?php
declare(strict_types=1);

namespace ChatLibros\Busqueda;

use ChatLibros\Libros\Libro;
use ChatLibros\Texto\Idioma;

/**
 * Cómo se busca en un libro: por párrafos (lo de siempre) o, en un
 * libro largo, por ventanas de oraciones, con el título del capítulo sumado a cada ventana y la
 * búsqueda en dos pasos (primero el capítulo, después el pasaje dentro de él).
 *
 * Los dos modos dan resultados distintos: el de párrafos es el que comprueban los vectores y la
 * evaluación de la muestra; el largo, el de un libro de más de 1.000 pasajes.
 */
final class AjustesDeBusqueda
{
    /** Desde cuántos pasajes se considera largo un libro (el cuento de ejemplo tiene 10; una novela larga, unos miles). */
    public const PASAJES_LIBRO_LARGO = 1000;

    /** Desde cuántos caracteres se considera largo, aunque tenga pocos pasajes (un libro de párrafos enormes o sin saltos de línea). */
    public const CARACTERES_LIBRO_LARGO = 200000;

    public function __construct(
        /** Oraciones por ventana; 0 = cada párrafo es un pasaje. */
        public readonly int $ventana = 0,
        /** Oraciones que se repiten entre una ventana y la siguiente. */
        public readonly int $solape = 1,
        /** Un párrafo de menos de tantos caracteres se une con el siguiente; 0 = no se une. */
        public readonly int $corto = 0,
        /** Si se suman las palabras del título del capítulo a cada pasaje. */
        public readonly bool $titulo = false,
        /** Si se busca primero el capítulo y después el pasaje dentro de él. */
        public readonly bool $dosPasos = false,
        /** Si se premia que las palabras de la pregunta estén juntas en el pasaje (no en chino ni japonés). */
        public readonly bool $proximidad = false,
        /** Si los pasajes se ordenan por BM25 en vez de por coseno (el umbral para callar sigue mirando el coseno). */
        public readonly bool $bm25 = false,
    ) {
    }

    public static function parrafos(): self
    {
        return new self(bm25: true);
    }

    /** @param bool $cjk en chino y japonés un párrafo «corto» tiene menos caracteres que en una lengua con espacios */
    public static function largo(bool $cjk = false): self
    {
        return new self(ventana: 3, solape: 1, corto: $cjk ? 50 : 150, titulo: true, dosPasos: true, proximidad: !$cjk, bm25: true);
    }

    public static function paraLibro(Libro $libro): self
    {
        return self::esLargo($libro)
            ? self::largo(Idioma::cargar($libro->idioma)->escritura === 'cjk')
            : self::parrafos();
    }

    /** Largo por número de pasajes o por tamaño: 紅樓夢 tiene 2,5 MB en 383 párrafos. */
    public static function esLargo(Libro $libro): bool
    {
        if (count($libro->pasajes) >= self::PASAJES_LIBRO_LARGO) {
            return true;
        }
        $total = 0;
        foreach ($libro->pasajes as $pasaje) {
            $total += mb_strlen($pasaje['texto']);
            if ($total >= self::CARACTERES_LIBRO_LARGO) {
                return true;
            }
        }
        return false;
    }
}
