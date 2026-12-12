<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Dibujo\Rectangulo;
use PortadasSvg\Libro\Libro;

/** La geometría de la maqueta: cajas de texto, paneles y adornos, para comprobar que nada se sale ni se pisa. */

/** Texto de la primera etiqueta de ese nombre en un documento XML, o vacío si no hay. */
function textoDe(DOMDocument $doc, string $etiqueta): string
{
    $nodo = $doc->getElementsByTagName($etiqueta)->item(0);

    return $nodo === null ? '' : $nodo->textContent;
}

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

/**
 * Caja estimada de cada bloque de texto del dibujo. Un bloque es un `<text>`: sus líneas son los `tspan`.
 * El lomo, girado, es una sola línea en vertical.
 *
 * @return list<array{texto: string, tamano: float, girado: bool, x0: float, x1: float, y0: float, y1: float}>
 */
function cajasDeTexto(string $cuerpo, Plantilla $plantilla): array
{
    $doc = new DOMDocument();
    verdadero($doc->loadXML('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">' . $cuerpo . '</svg>'), 'el dibujo no es XML válido');

    $cajas = [];
    foreach ($doc->getElementsByTagName('text') as $elemento) {
        // Los dígitos bajo las barras del código (en negro puro) van dentro de su hueco: son parte del código.
        if ($elemento->getAttribute('fill') === '#000000') {
            continue;
        }
        $tamano = (float) $elemento->getAttribute('font-size');
        $espaciado = (float) $elemento->getAttribute('letter-spacing');

        if ($elemento->getAttribute('transform') !== '') {
            if (preg_match('/translate\((-?[\d.]+) (-?[\d.]+)\) rotate\((-?\d+)\)/', $elemento->getAttribute('transform'), $giro) !== 1) {
                throw new RuntimeException('el transform del lomo no tiene el formato esperado: ' . $elemento->getAttribute('transform'));
            }
            $x = (float) $giro[1];
            $y = (float) $giro[2];
            $largo = anchoEstimado($elemento->textContent, $tamano, $espaciado, $plantilla, caraDe($elemento));
            // Con rotate(90) las letras crecen hacia +x; con rotate(-90), hacia -x.
            $hacia = (int) $giro[3] === 90 ? 0.8 : 0.2;
            $cajas[] = [
                'texto' => $elemento->textContent,
                'tamano' => $tamano,
                'girado' => true,
                'x0' => $x - (1 - $hacia) * $tamano,
                'x1' => $x + $hacia * $tamano,
                'y0' => $y - $largo / 2,
                'y1' => $y + $largo / 2,
            ];
            continue;
        }

        $anclaje = $elemento->getAttribute('text-anchor') ?: 'start';
        $base = (float) $elemento->getAttribute('y');
        $caja = ['texto' => [], 'tamano' => $tamano, 'girado' => false, 'x0' => INF, 'x1' => -INF, 'y0' => INF, 'y1' => -INF];
        foreach ($elemento->getElementsByTagName('tspan') as $tspan) {
            $base += (float) $tspan->getAttribute('dy');
            $texto = str_replace("\u{00A0}", '', $tspan->textContent);
            if ($texto === '') {
                continue;
            }
            $x = (float) $tspan->getAttribute('x');
            $ancho = anchoEstimado($texto, $tamano, $espaciado, $plantilla, caraDe($elemento));
            [$izquierda, $derecha] = match ($anclaje) {
                'middle' => [$x - $ancho / 2, $x + $ancho / 2],
                'end' => [$x - $ancho, $x],
                default => [$x, $x + $ancho],
            };
            $caja['texto'][] = $texto;
            $caja['x0'] = min($caja['x0'], $izquierda);
            $caja['x1'] = max($caja['x1'], $derecha);
            $caja['y0'] = min($caja['y0'], $base - 0.8 * $tamano);
            $caja['y1'] = max($caja['y1'], $base + 0.2 * $tamano);
        }
        if ($caja['texto'] !== []) {
            $caja['texto'] = implode(' / ', $caja['texto']);
            $cajas[] = $caja;
        }
    }

    return $cajas;
}

/**
 * Panel de corte donde cae el centro horizontal de una caja, o null si no cae en ninguno.
 *
 * @param array{x0: float, x1: float, y0: float, y1: float} $caja
 */
function panelDe(Disposicion $medidas, array $caja, Libro $libro): ?Rectangulo
{
    $centro = ($caja['x0'] + $caja['x1']) / 2;
    $nombres = ['contratapa', 'lomo', 'portada'];
    if ($libro->formato->solapas > 0) {
        $nombres[] = 'solapa-contratapa';
        $nombres[] = 'solapa-portada';
    }
    foreach ($nombres as $nombre) {
        $panel = $medidas->pieza($nombre);
        if ($centro >= $panel->x && $centro <= $panel->x + $panel->ancho) {
            return $panel;
        }
    }

    return null;
}

/**
 * Si la caja cabe entera dentro del panel de corte.
 *
 * @param array{x0: float, x1: float, y0: float, y1: float} $caja
 */
function dentro(array $caja, Rectangulo $panel): bool
{
    return $caja['x0'] >= $panel->x - 1e-6 && $caja['x1'] <= $panel->x + $panel->ancho + 1e-6
        && $caja['y0'] >= $panel->y - 1e-6 && $caja['y1'] <= $panel->y + $panel->alto + 1e-6;
}

