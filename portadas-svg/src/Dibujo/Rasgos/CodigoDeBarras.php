<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Ean13;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/**
 * El código de barras EAN-13 del ISBN, dibujado en el hueco blanco de la contratapa: franjas negras, guardas más largas y
 * los dígitos debajo.
 *
 * Es parte de `Plantilla` (se usa desde ella) y se apoya en sus ayudas de texto.
 */
trait CodigoDeBarras
{
    /** Código de barras dentro del hueco: módulos de zona en blanco a la izquierda y a la derecha, distancia de las barras al borde superior, su alto, lo que más bajan las guardas y el tamaño de los dígitos. */
    protected const CODIGO_BLANCO_IZQUIERDA = 11;
    protected const CODIGO_BLANCO_DERECHA = 7;
    protected const CODIGO_BARRAS_Y = 1.5;
    protected const CODIGO_BARRAS_ALTO = 19.0;
    protected const CODIGO_GUARDA_EXTRA = 1.6;
    protected const CODIGO_DIGITOS_TAMANO = 2.8;

    /**
     * El código de barras EAN-13 del ISBN dentro de su hueco blanco, en negro puro. Sin ISBN, o con uno cuyo dígito de
     * control no cuadra, el hueco se queda en blanco para que lo ponga quien imprime.
     */
    protected function codigoDeBarras(Libro $libro, Rectangulo $caja): string
    {
        $ean = Ean13::desdeIsbn($libro->textos->isbn);
        if ($ean === null) {
            return '';
        }
        $modulos = Ean13::modulos($ean);
        $modulo = $caja->ancho / (self::CODIGO_BLANCO_IZQUIERDA + Ean13::MODULOS + self::CODIGO_BLANCO_DERECHA);
        $x0 = $caja->x + self::CODIGO_BLANCO_IZQUIERDA * $modulo;
        $y = $caja->y + self::CODIGO_BARRAS_Y;

        $trazado = '';
        foreach (Ean13::franjas($modulos) as [$desde, $cuantos]) {
            $alto = self::CODIGO_BARRAS_ALTO + (Ean13::esGuarda($desde) ? self::CODIGO_GUARDA_EXTRA : 0.0);
            $trazado .= 'M' . Svg::n($x0 + $desde * $modulo) . ' ' . Svg::n($y) . 'h' . Svg::n($cuantos * $modulo) . 'v' . Svg::n($alto) . 'h' . Svg::n(-$cuantos * $modulo) . 'z';
        }
        $svg = Svg::elemento('path', ['d' => $trazado, 'fill' => '#000000']);

        // Los dígitos van debajo: el primero a la izquierda de las barras y los otros dos grupos de seis bajo cada mitad.
        $linea = $y + self::CODIGO_BARRAS_ALTO + self::CODIGO_GUARDA_EXTRA + self::CODIGO_DIGITOS_TAMANO * 0.85;
        $negro = '#000000';
        $svg .= $this->parrafo([$ean[0]], $x0 - 2.5 * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', $negro);
        $svg .= $this->parrafo([substr($ean, 1, 6)], $x0 + (3 + 21) * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', $negro, ['letter-spacing' => 0.9]);
        $svg .= $this->parrafo([substr($ean, 7, 6)], $x0 + (50 + 21) * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', $negro, ['letter-spacing' => 0.9]);

        return $svg;
    }
}
