<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Plantilla;

/** Las cajas de todo el texto de una pieza, con su posición y su tamaño. */

/**
 * Caja estimada de cada bloque de texto del dibujo. Un bloque es un `<text>`: sus líneas son los `tspan`.
 * El lomo, girado, es una sola línea en vertical.
 *
 * @return list<array{texto: string, tamano: float, girado: bool, x0: float, x1: float, y0: float, y1: float}>
 */
function cajasDeTexto(string $cuerpo, Plantilla $plantilla): array
{
    $doc = documentoDeDibujo($cuerpo);

    $cajas = [];
    foreach ($doc->getElementsByTagName('text') as $elemento) {
        // Los dígitos bajo las barras del código (en negro puro) van dentro de su hueco: son parte del código.
        if ($elemento->getAttribute('fill') === '#000000') {
            continue;
        }
        $tamano = (float) $elemento->getAttribute('font-size');
        // Con más de 50 mm es la inicial enorme del monograma, detrás del título a propósito: es fondo, no texto que se pise.
        if ($tamano > 50.0) {
            continue;
        }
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
