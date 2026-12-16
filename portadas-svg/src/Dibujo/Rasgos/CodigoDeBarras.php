<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Complemento;
use PortadasSvg\Dibujo\Ean13;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Dibujo\Svg;
use PortadasSvg\Libro\Libro;

/**
 * El código de barras EAN-13 del ISBN (o del ISSN, con su complemento de precio o de número si lo hay), dibujado en el hueco blanco de la contratapa: franjas negras, guardas más largas y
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
    /** Complemento: módulos de espacio entre el EAN-13 y él, y lo que bajan sus barras para dejar los dígitos arriba. */
    protected const CODIGO_COMPLEMENTO_ESPACIO = 9;
    protected const CODIGO_COMPLEMENTO_BAJADA = 3.6;

    /** Los 13 dígitos del EAN del libro: los de su ISBN o, sin él, los de su ISSN; null si no hay ninguno válido. */
    protected function eanDelLibro(Libro $libro): ?string
    {
        return Ean13::desdeIsbn($libro->textos->isbn) ?? Ean13::desdeIssn($libro->textos->issn);
    }

    /** El complemento del libro si trae un EAN y un complemento de 2 o 5 dígitos; si no, una cadena vacía. */
    protected function complementoDelLibro(Libro $libro): string
    {
        return $this->eanDelLibro($libro) !== null && Complemento::valido($libro->textos->complemento) ? $libro->textos->complemento : '';
    }

    /**
     * Cuánto mide el hueco del código a lo ancho: `$base` si no hay complemento y, con él, lo que hace falta para que las
     * barras sigan en la misma escala.
     */
    protected function anchoDelCodigo(Libro $libro, float $base): float
    {
        $complemento = $this->complementoDelLibro($libro);
        if ($complemento === '') {
            return $base;
        }
        $nominal = self::CODIGO_BLANCO_IZQUIERDA + Ean13::MODULOS + self::CODIGO_BLANCO_DERECHA;

        return $base / $nominal * ($nominal + self::CODIGO_COMPLEMENTO_ESPACIO + strlen(Complemento::modulos($complemento)));
    }

    /**
     * El código de barras EAN-13 dentro de su hueco blanco, en negro puro. Sin ISBN ni ISSN, o con uno cuyo dígito de
     * control no cuadra, el hueco se queda en blanco para que lo ponga quien imprime.
     */
    protected function codigoDeBarras(Libro $libro, Rectangulo $caja): string
    {
        $ean = $this->eanDelLibro($libro);
        if ($ean === null) {
            return '';
        }
        $complemento = $this->complementoDelLibro($libro);
        $modulos = Ean13::modulos($ean);
        $extra = $complemento === '' ? 0 : self::CODIGO_COMPLEMENTO_ESPACIO + strlen(Complemento::modulos($complemento));
        $modulo = $caja->ancho / (self::CODIGO_BLANCO_IZQUIERDA + Ean13::MODULOS + $extra + self::CODIGO_BLANCO_DERECHA);
        $x0 = $caja->x + self::CODIGO_BLANCO_IZQUIERDA * $modulo;
        $y = $caja->y + self::CODIGO_BARRAS_Y;

        $trazado = '';
        foreach (Ean13::franjas($modulos) as [$desde, $cuantos]) {
            $alto = self::CODIGO_BARRAS_ALTO + (Ean13::esGuarda($desde) ? self::CODIGO_GUARDA_EXTRA : 0.0);
            $trazado .= $this->barra($x0 + $desde * $modulo, $y, $cuantos * $modulo, $alto);
        }
        $negro = '#000000';
        $svg = '';

        // El complemento va a la derecha, con sus barras más bajas y sus dígitos encima.
        if ($complemento !== '') {
            $inicio = $x0 + (Ean13::MODULOS + self::CODIGO_COMPLEMENTO_ESPACIO) * $modulo;
            foreach (Ean13::franjas(Complemento::modulos($complemento)) as [$desde, $cuantos]) {
                $trazado .= $this->barra($inicio + $desde * $modulo, $y + self::CODIGO_COMPLEMENTO_BAJADA, $cuantos * $modulo, self::CODIGO_BARRAS_ALTO - self::CODIGO_COMPLEMENTO_BAJADA);
            }
            $ancho = strlen(Complemento::modulos($complemento)) * $modulo;
            $svg .= $this->parrafo([$complemento], $inicio + $ancho / 2, $y + self::CODIGO_COMPLEMENTO_BAJADA - 0.9, self::CODIGO_DIGITOS_TAMANO, 'middle', $negro, ['letter-spacing' => 0.9]);
        }
        $svg = Svg::elemento('path', ['d' => $trazado, 'fill' => $negro]) . $svg;

        // Los dígitos van debajo: el primero a la izquierda de las barras y los otros dos grupos de seis bajo cada mitad.
        $linea = $y + self::CODIGO_BARRAS_ALTO + self::CODIGO_GUARDA_EXTRA + self::CODIGO_DIGITOS_TAMANO * 0.85;
        $svg .= $this->parrafo([$ean[0]], $x0 - 2.5 * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', $negro);
        $svg .= $this->parrafo([substr($ean, 1, 6)], $x0 + (3 + 21) * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', $negro, ['letter-spacing' => 0.9]);
        $svg .= $this->parrafo([substr($ean, 7, 6)], $x0 + (50 + 21) * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', $negro, ['letter-spacing' => 0.9]);

        return $svg;
    }

    /** Una barra negra como trazado: desde (x, y), de `$ancho` por `$alto`. */
    private function barra(float $x, float $y, float $ancho, float $alto): string
    {
        return 'M' . Svg::n($x) . ' ' . Svg::n($y) . 'h' . Svg::n($ancho) . 'v' . Svg::n($alto) . 'h' . Svg::n(-$ancho) . 'z';
    }
}
