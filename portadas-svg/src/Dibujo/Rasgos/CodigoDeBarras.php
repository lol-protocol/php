<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Color;
use PortadasSvg\Dibujo\Complemento;
use PortadasSvg\Dibujo\Ean13;
use PortadasSvg\Dibujo\FranjasDeBarras;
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
    use MedidasDelCodigo;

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
        $extra = $complemento === '' ? 0 : self::CODIGO_COMPLEMENTO_ESPACIO + strlen(Complemento::modulos($complemento));
        $modulo = $caja->ancho / (self::CODIGO_BLANCO_IZQUIERDA + Ean13::MODULOS + $extra + self::CODIGO_BLANCO_DERECHA);
        $x0 = $caja->x + self::CODIGO_BLANCO_IZQUIERDA * $modulo;
        $y = $caja->y + self::CODIGO_BARRAS_Y;

        $trazado = $this->barras(Ean13::modulos($ean), $x0, $y, $modulo, true);
        $complementoSvg = '';
        if ($complemento !== '') {
            // El complemento va a la derecha, con sus barras más bajas y sus dígitos encima.
            $inicio = $x0 + (Ean13::MODULOS + self::CODIGO_COMPLEMENTO_ESPACIO) * $modulo;
            $trazado .= $this->barras(Complemento::modulos($complemento), $inicio, $y, $modulo, false);
            $complementoSvg = $this->parrafo([$complemento], $inicio + strlen(Complemento::modulos($complemento)) * $modulo / 2, $y + self::CODIGO_COMPLEMENTO_BAJADA - 0.9, self::CODIGO_DIGITOS_TAMANO, 'middle', Color::NEGRO, ['letter-spacing' => 0.9]);
        }

        return Svg::elemento('path', ['d' => $trazado, 'fill' => Color::NEGRO]) . $complementoSvg . $this->digitos($ean, $x0, $y, $modulo);
    }

    /** Las barras de unos módulos como trazado: las del EAN-13 llevan guardas más largas y las del complemento empiezan más abajo. */
    private function barras(string $modulos, float $x0, float $y, float $modulo, bool $ean): string
    {
        $trazado = '';
        foreach (FranjasDeBarras::franjas($modulos) as [$desde, $cuantos]) {
            $arriba = $ean ? 0.0 : self::CODIGO_COMPLEMENTO_BAJADA;
            $alto = self::CODIGO_BARRAS_ALTO - $arriba + ($ean && FranjasDeBarras::esGuarda($desde) ? self::CODIGO_GUARDA_EXTRA : 0.0);
            $trazado .= $this->barra($x0 + $desde * $modulo, $y + $arriba, $cuantos * $modulo, $alto);
        }

        return $trazado;
    }

    /** Los dígitos van debajo: el primero a la izquierda de las barras y los otros dos grupos de seis bajo cada mitad. */
    private function digitos(string $ean, float $x0, float $y, float $modulo): string
    {
        $linea = $y + self::CODIGO_BARRAS_ALTO + self::CODIGO_GUARDA_EXTRA + self::CODIGO_DIGITOS_TAMANO * 0.85;

        return $this->parrafo([$ean[0]], $x0 - 2.5 * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', Color::NEGRO)
            . $this->parrafo([substr($ean, 1, 6)], $x0 + (3 + 21) * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', Color::NEGRO, ['letter-spacing' => 0.9])
            . $this->parrafo([substr($ean, 7, 6)], $x0 + (50 + 21) * $modulo, $linea, self::CODIGO_DIGITOS_TAMANO, 'middle', Color::NEGRO, ['letter-spacing' => 0.9]);
    }

    /** Una barra negra como trazado: desde (x, y), de `$ancho` por `$alto`. */
    private function barra(float $x, float $y, float $ancho, float $alto): string
    {
        return 'M' . Svg::n($x) . ' ' . Svg::n($y) . 'h' . Svg::n($ancho) . 'v' . Svg::n($alto) . 'h' . Svg::n(-$ancho) . 'z';
    }
}
