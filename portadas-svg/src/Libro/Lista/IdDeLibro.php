<?php

declare(strict_types=1);

namespace PortadasSvg\Libro\Lista;

use PortadasSvg\Apoyo\Nombres;

/** El nombre de carpeta de un libro de una lista que no trae `id`. */
final class IdDeLibro
{
    /** Cuántos caracteres puede tener el nombre de carpeta de un libro. */
    public const MAXIMO = 80;

    /**
     * Nombre de carpeta a partir del autor y el título, para el libro que no trae `id`. Un texto sin letras
     * latinas (un título en chino, en árabe…) no aporta nada al nombre, así que se le añade un sufijo corto sacado
     * de él: dos libros del mismo autor con títulos así no chocan, y el nombre no cambia si cambia el orden de la lista.
     *
     * @param array<string, mixed> $datos
     */
    public static function de(array $datos): string
    {
        $texto = static fn (string $campo): string => is_string($datos[$campo] ?? null) ? $datos[$campo] : '';
        $autor = $texto('autor');
        $titulo = $texto('titulo');
        $base = Nombres::slug("$autor $titulo", self::MAXIMO);
        $sinLetras = $texto('titulo') !== '' && Nombres::slug($titulo) === '';
        if ($base === '' || $sinLetras) {
            $sufijo = substr(md5("$autor\0$titulo"), 0, 6);
            $base = Nombres::slug($autor, self::MAXIMO - 7) ?: 'libro';

            return "$base-$sufijo";
        }

        return $base;
    }

    /** El `id` que trae una fila: solo letras minúsculas sin tilde, cifras y guiones. */
    public static function valido(string $valor): string
    {
        return preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $valor) === 1 && strlen($valor) <= self::MAXIMO
            ? $valor
            : throw new \InvalidArgumentException("'id' debe llevar solo letras minúsculas sin tilde, cifras y guiones (hasta " . self::MAXIMO . " caracteres), no «{$valor}».");
    }
}
