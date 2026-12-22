<?php

declare(strict_types=1);

use PortadasSvg\Salida\Generador;

/** Lo que escribe el generador con el libro de ejemplo: archivos, SVG y cuántas veces sale algo. */

/**
 * Escribe el libro de ejemplo (con estos cambios) en `$dir` y devuelve los archivos escritos.
 *
 * @param array<string, mixed> $cambios
 * @param list<string> $ocultar
 * @return list<string>
 */
function escribirDeEjemplo(array $cambios, string $dir, bool $trazos = false, array $ocultar = []): array
{
    return Generador::escribir(libroDeEjemplo($cambios), $dir, $trazos, $ocultar);
}

/**
 * El SVG de una pieza (`portada`, `contratapa`, `lomo`…) de un libro de ejemplo con esos cambios: lo escribe en una carpeta
 * temporal con el generador de verdad y lo lee. Para las pruebas que solo miran qué lleva una pieza.
 *
 * @param array<string, mixed> $cambios
 */
function svgDeEjemplo(array $cambios = [], string $pieza = 'portada', bool $trazos = false): string
{
    $svg = '';
    conCarpeta(static function (string $dir) use ($cambios, $pieza, $trazos, &$svg): void {
        escribirDeEjemplo($cambios, $dir, $trazos);
        $svg = leer("$dir/$pieza.svg");
    });

    return $svg;
}

/**
 * Cuántas veces sale `$aguja` en una pieza del libro de ejemplo.
 *
 * @param array<string, mixed> $cambios
 */
function ocurrenciasEnSvg(string $aguja, array $cambios = [], string $pieza = 'portada'): int
{
    return substr_count(svgDeEjemplo($cambios, $pieza), $aguja);
}
