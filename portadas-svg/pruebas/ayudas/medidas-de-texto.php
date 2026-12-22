<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Plantilla;

/** El ancho que ocupa un texto y su cara tipográfica, para comprobar la maqueta. */

/**
 * Ancho estimado de una línea con la tabla de anchos de la cara con que se pinta, la misma que usan
 * las plantillas. `$extra` son los atributos font-style y font-weight del texto.
 *
 * @param array<string, float|int|string> $extra
 */
function anchoEstimado(string $texto, float $tamano, float $espaciado, Plantilla $plantilla, array $extra = []): float
{
    return $plantilla->medidaDe($extra)->em($texto) * $tamano + $espaciado * mb_strlen($texto);
}

/**
 * Los atributos de cara tipográfica de un `<text>`, en la forma que entiende `Plantilla::medidaDe`.
 *
 * @return array<string, string>
 */
function caraDe(DOMElement $elemento): array
{
    $cara = [];
    foreach (['font-style', 'font-weight'] as $atributo) {
        if ($elemento->getAttribute($atributo) !== '') {
            $cara[$atributo] = $elemento->getAttribute($atributo);
        }
    }

    return $cara;
}
