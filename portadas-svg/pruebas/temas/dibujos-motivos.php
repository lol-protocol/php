<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Adornos\Motivo;
use PortadasSvg\Libro\Catalogo;

/** Pruebas de los motivos de las categorías y de la huella de los dibujos. */

return [
    'Cada categoría tiene su motivo, y cabe en su cuadrado' => function (): void {
        igual(array_column(Catalogo::categorias(), 'slug'), Motivo::CATEGORIAS);
        $mal = [];
        foreach (Motivo::CATEGORIAS as $categoria) {
            foreach ([3.0, 6.5, 12.0] as $radio) {
                $dibujo = Motivo::dibujar($categoria, 50.0, 60.0, $radio, '#000000');
                if ($dibujo === '') {
                    $mal[] = "$categoria no dibuja nada";
                    continue;
                }
                foreach (adornos($dibujo) as $caja) {
                    if ($caja['x0'] < 50.0 - $radio - 0.2 || $caja['x1'] > 50.0 + $radio + 0.2 || $caja['y0'] < 60.0 - $radio - 0.2 || $caja['y1'] > 60.0 + $radio + 0.2) {
                        $mal[] = sprintf('%s radio %g: x %.2f–%.2f, y %.2f–%.2f', $categoria, $radio, $caja['x0'], $caja['x1'], $caja['y0'], $caja['y1']);
                        break;
                    }
                }
            }
        }
        verdadero($mal === [], "motivos fuera de su cuadrado:\n  " . implode("\n  ", $mal));
        igual('', Motivo::dibujar('inventada', 0.0, 0.0, 5.0, '#000000'));
    },

    'La contratapa lleva el motivo de la categoría solo si el libro tiene una' => function (): void {
        $sin = svgDeEjemplo([], 'contratapa');
        $con = svgDeEjemplo(['categoria' => 'poesia'], 'contratapa');
        verdadero(substr_count($con, '<polyline') > substr_count($sin, '<polyline'), 'la lira no está');
        cuenta(0, $sin, '<polyline');
    },

    'El lomo lleva el motivo de la categoría solo si es ancho, y la portada sobria también' => function (): void {
        verdadero(ocurrenciasEnSvg('<polyline', ['categoria' => 'leyes', 'paginas' => 224], 'lomo') > 0, 'el lomo de 11,2 mm no lleva motivo');
        igual(0, ocurrenciasEnSvg('<polyline', ['categoria' => 'leyes', 'paginas' => 60], 'lomo')); // 3 mm: no cabe
        igual(0, ocurrenciasEnSvg('<polyline', ['paginas' => 224], 'lomo'));
        verdadero(ocurrenciasEnSvg('<polyline', ['categoria' => 'leyes', 'plantilla' => 'sobria'], 'portada') > ocurrenciasEnSvg('<polyline', ['plantilla' => 'sobria'], 'portada'), 'la portada sobria no lleva motivo');
    },

    'Los dibujos no cambian sin querer' => function (): void {
        $ruta = __DIR__ . '/../referencias/dibujos.json';
        $ahora = huellasDeDibujos();
        $leidas = is_file($ruta) ? json_decode(leer($ruta), true) : null;
        if (!is_array($leidas)) {
            throw new RuntimeException('falta pruebas/referencias/dibujos.json: se crea con `php pruebas/ejecutar.php --actualizar-dibujos`');
        }
        /** @var array<string, string> $guardadas */
        $guardadas = $leidas;

        $cambiaron = [];
        foreach ($ahora as $nombre => $huella) {
            if (($guardadas[$nombre] ?? null) !== $huella) {
                $cambiaron[] = $nombre . (isset($guardadas[$nombre]) ? '' : ' (nuevo)');
            }
        }
        foreach (array_diff_key($guardadas, $ahora) as $nombre => $huella) {
            $cambiaron[] = "$nombre (ya no existe)";
        }
        verdadero($cambiaron === [], count($cambiaron) . " dibujos cambiaron; si es a propósito, `php pruebas/ejecutar.php --actualizar-dibujos`:\n  " . implode("\n  ", array_slice($cambiaron, 0, 10)));
    },
];
