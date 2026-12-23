<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/**
 * Hoja de contactos: un solo SVG (`indice.svg`) con la portada de cada libro en miniatura, su título y su autor, para
 * revisar de un vistazo un catálogo de cientos de libros. Es SVG puro, sin HTML ni JavaScript: cada portada se
 * refiere a su `portada.svg` por ruta relativa, así que el índice solo se ve bien al lado de las carpetas de los libros.
 */
final class HojaDeContactos
{
    /** Columnas de la hoja y medidas de cada celda, en mm. */
    private const COLUMNAS = 6;
    private const MARGEN = 6.0;
    private const PIE = 14.0;

    /** @param list<Libro> $libros en el orden en que se muestran */
    public static function svg(array $libros): string
    {
        $celdaAncho = CeldaDeContactos::ANCHO;
        $filas = (int) max(1, ceil(count($libros) / self::COLUMNAS));
        $ancho = self::COLUMNAS * ($celdaAncho + self::MARGEN) + self::MARGEN;

        $altos = CeldaDeContactos::altos($libros);
        $cuerpo = '';
        $y = self::MARGEN;
        for ($fila = 0; $fila < $filas; $fila++) {
            $grupo = array_slice($libros, $fila * self::COLUMNAS, self::COLUMNAS, true);
            $altoFila = 0.0;
            foreach ($libros as $posicion => $libro) {
                if (intdiv($posicion, self::COLUMNAS) === $fila) {
                    $altoFila = max($altoFila, $altos[$posicion]);
                }
            }
            foreach ($grupo as $posicion => $libro) {
                $x = self::MARGEN + ($posicion % self::COLUMNAS) * ($celdaAncho + self::MARGEN);
                $cuerpo .= CeldaDeContactos::de($libro, $x, $y, $altos[$posicion]);
            }
            $y += $altoFila + self::PIE;
        }

        $vista = new Rectangulo(0.0, 0.0, $ancho, $y);
        $descripcion = self::descripcion($libros);

        return Svg::documento($vista, 'Índice de portadas', $descripcion, 'es', Svg::elemento('rect', ['x' => 0.0, 'y' => 0.0, 'width' => $ancho, 'height' => $y, 'fill' => Color::BLANCO]) . $cuerpo);
    }

    /** @param list<Libro> $libros */
    private static function descripcion(array $libros): string
    {
        $primeros = array_map(static fn (Libro $libro): string => "{$libro->textos->titulo}, {$libro->textos->autor}", array_slice($libros, 0, 10));

        return count($libros) . ' portadas: ' . implode('; ', $primeros) . (count($libros) > 10 ? '…' : '');
    }
}
