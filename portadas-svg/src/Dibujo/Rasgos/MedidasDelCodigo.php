<?php

declare(strict_types=1);

namespace PortadasSvg\Dibujo\Rasgos;

use PortadasSvg\Dibujo\Complemento;
use PortadasSvg\Dibujo\Ean13;
use PortadasSvg\Libro\Libro;

/**
 * Las medidas del código de barras dentro de su hueco, en mm (y módulos, donde se diga), y qué EAN y complemento lleva el libro.
 *
 * Es parte de `CodigoDeBarras` (se usa desde él).
 */
trait MedidasDelCodigo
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
}
