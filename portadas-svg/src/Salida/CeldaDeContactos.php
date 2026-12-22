<?php

declare(strict_types=1);

namespace PortadasSvg\Salida;

use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/** Una celda de la hoja de contactos: la portada de un libro con su título y su autor debajo. */
final class CeldaDeContactos
{
    /** Ancho de la celda, en mm. */
    public const ANCHO = 44.0;
    private const TITULO_TAMANO = 3.4;
    private const AUTOR_TAMANO = 2.8;
    private const TITULO_MAXIMO = 26;

    /**
     * El alto de cada portada al ancho de la celda.
     *
     * @param list<Libro> $libros
     * @return array<int, float>
     */
    public static function altos(array $libros): array
    {
        $altos = [];
        foreach ($libros as $posicion => $libro) {
            $vista = (new Disposicion($libro))->vista('portada');
            $altos[$posicion] = self::ANCHO * $vista->alto / $vista->ancho;
        }

        return $altos;
    }

    /** La portada de un libro en su celda, con su título y su autor debajo. */
    public static function de(Libro $libro, float $x, float $y, float $alto): string
    {
        $imagen = Svg::elemento('image', [
            'x' => $x, 'y' => $y, 'width' => self::ANCHO, 'height' => $alto,
            'preserveAspectRatio' => 'xMidYMin meet', 'xlink:href' => "{$libro->id}/portada.svg",
        ]);
        $titulo = self::texto($libro->textos->titulo, $x, $y + $alto + self::TITULO_TAMANO + 1.0, self::TITULO_TAMANO, '#1d1b17', 'bold');
        $autor = self::texto($libro->textos->autor, $x, $y + $alto + self::TITULO_TAMANO + 1.0 + self::AUTOR_TAMANO + 1.0, self::AUTOR_TAMANO, '#5b574d', 'normal');

        return $imagen . $titulo . $autor;
    }

    private static function texto(string $texto, float $x, float $y, float $tamano, string $color, string $peso): string
    {
        $corto = mb_strlen($texto) > self::TITULO_MAXIMO ? rtrim(mb_substr($texto, 0, self::TITULO_MAXIMO - 1)) . '…' : $texto;

        return Svg::elemento('text', ['x' => $x, 'y' => $y, 'font-family' => 'sans-serif', 'font-size' => $tamano, 'font-weight' => $peso, 'fill' => $color], Svg::e($corto));
    }
}
