<?php

declare(strict_types=1);

/** Los adornos que el texto no debe pisar (líneas, polígonos, círculos y rectángulos chicos) y cómo saber si dos cajas se montan. */

/**
 * Adornos que el texto no debe pisar: líneas, polígonos, rectángulos pequeños (barras y reglas de
 * acento, de 3 mm de alto o menos) y el hueco blanco del código de barras. Los marcos y los fondos
 * son contenedores y no cuentan.
 *
 * @return list<array{texto: string, x0: float, x1: float, y0: float, y1: float}>
 */
function adornos(string $cuerpo): array
{
    $doc = new DOMDocument();
    verdadero($doc->loadXML('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">' . $cuerpo . '</svg>'), 'el dibujo no es XML válido');

    $adornos = [];
    foreach ($doc->getElementsByTagName('line') as $linea) {
        $mitad = (float) $linea->getAttribute('stroke-width') / 2;
        $x = [(float) $linea->getAttribute('x1'), (float) $linea->getAttribute('x2')];
        $y = [(float) $linea->getAttribute('y1'), (float) $linea->getAttribute('y2')];
        $adornos[] = ['texto' => 'una línea', 'x0' => min($x) - $mitad, 'x1' => max($x) + $mitad, 'y0' => min($y) - $mitad, 'y1' => max($y) + $mitad];
    }
    foreach (['polygon', 'polyline'] as $etiqueta) {
        foreach ($doc->getElementsByTagName($etiqueta) as $poligono) {
            $mitad = (float) $poligono->getAttribute('stroke-width') / 2;
            $x = [];
            $y = [];
            foreach (explode(' ', $poligono->getAttribute('points')) as $punto) {
                [$px, $py] = explode(',', $punto);
                $x[] = (float) $px;
                $y[] = (float) $py;
            }
            $adornos[] = ['texto' => 'un ornamento', 'x0' => min($x) - $mitad, 'x1' => max($x) + $mitad, 'y0' => min($y) - $mitad, 'y1' => max($y) + $mitad];
        }
    }
    foreach ($doc->getElementsByTagName('circle') as $circulo) {
        $mitad = (float) $circulo->getAttribute('stroke-width') / 2;
        $cx = (float) $circulo->getAttribute('cx');
        $cy = (float) $circulo->getAttribute('cy');
        $r = (float) $circulo->getAttribute('r') + $mitad;
        $adornos[] = ['texto' => 'un ornamento', 'x0' => $cx - $r, 'x1' => $cx + $r, 'y0' => $cy - $r, 'y1' => $cy + $r];
    }
    foreach ($doc->getElementsByTagName('rect') as $rectangulo) {
        $relleno = $rectangulo->getAttribute('fill');
        $alto = (float) $rectangulo->getAttribute('height');
        $esCodigo = $relleno === '#ffffff' && $alto <= 30.0;
        if ($esCodigo || ($relleno !== 'none' && $alto <= 3.0)) {
            $x = (float) $rectangulo->getAttribute('x');
            $y = (float) $rectangulo->getAttribute('y');
            $adornos[] = [
                'texto' => $esCodigo ? 'el hueco del código de barras' : 'una regla',
                'x0' => $x,
                'x1' => $x + (float) $rectangulo->getAttribute('width'),
                'y0' => $y,
                'y1' => $y + $alto,
            ];
        }
    }

    return $adornos;
}

/**
 * Si dos cajas se montan una sobre otra. Que se toquen por el borde no cuenta.
 *
 * @param array{x0: float, x1: float, y0: float, y1: float} $a
 * @param array{x0: float, x1: float, y0: float, y1: float} $b
 */
function seSolapan(array $a, array $b): bool
{
    return $a['x0'] < $b['x1'] && $b['x0'] < $a['x1'] && $a['y0'] < $b['y1'] && $b['y0'] < $a['y1'];
}
