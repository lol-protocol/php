<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Apoyo\Partes;
use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Texto\TamanoDeLetra;

/**
 * El pie de la contratapa: la editorial con su colección y volumen, y el hueco del código de barras con su ISBN o ISSN.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus ayudas de texto y de dibujo.
 */
trait PieDeLaContratapa
{
    /** El pie y, a su derecha, el hueco en blanco del código de barras (lo dibuja el rasgo `CodigoDeBarras`) con su ISBN o ISSN encima. */
    protected function pieDeLaContratapa(Libro $libro, Rectangulo $panel, float $x, float $ancho): string
    {
        $anchoDelCodigo = $this->anchoDelCodigo($libro, self::CODIGO_ANCHO);
        $caja = new Rectangulo($panel->x + $panel->ancho - self::MARGEN - $anchoDelCodigo, $panel->y + $panel->alto - self::CODIGO_Y, $anchoDelCodigo, self::CODIGO_ALTO);
        $svg = $this->editorial($libro, $x, $panel->y + $panel->alto - self::PIE_Y, 'start', $ancho - $anchoDelCodigo - self::CODIGO_SEPARACION)
            . $this->rectangulo($caja, ['fill' => Color::BLANCO])
            . $this->codigoDeBarras($libro, $caja);
        $numero = $libro->textos->isbn !== '' ? 'ISBN ' . $libro->textos->isbn : ($libro->textos->issn !== '' ? 'ISSN ' . $libro->textos->issn : '');
        if ($numero !== '') {
            $svg .= $this->rotulo($numero, $caja->x + $anchoDelCodigo, $caja->y - self::ISBN_SEPARACION, $anchoDelCodigo, new TamanoDeLetra(self::ISBN_TAMANO_MAX, self::ISBN_TAMANO_MIN), 'end', $libro->colores['texto']);
        }

        return $svg;
    }

    /** Pie con editorial y colección, si hay alguna, en una sola línea que cabe en `ancho`. */
    protected function editorial(Libro $libro, float $x, float $y, string $anclaje, float $ancho): string
    {
        $pie = Partes::unir([$libro->textos->editorial, $libro->textos->coleccion, $this->rotuloDeVolumen($libro)]);

        return $pie === '' ? '' : $this->rotulo($pie, $x, $y, $ancho, new TamanoDeLetra(self::PIE_TAMANO_MAX, self::PIE_TAMANO_MIN), $anclaje, $libro->colores['texto']);
    }
}
