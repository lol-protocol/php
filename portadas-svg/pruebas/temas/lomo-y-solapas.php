<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Disposicion;
use PortadasSvg\Dibujo\Plantilla;

/** Pruebas del lomo y las solapas con las siete plantillas, en varios anchos de lomo y formatos. */

return [
    'Lomo y solapas: ningún texto se sale de su panel ni se pisa con otro, en las siete plantillas y en varios formatos' => function (): void {
        $mal = [];
        foreach (librosDeLomoYSolapas() as $libro) {
            $plantilla = Plantilla::crear($libro->plantilla);
            $medidas = new Disposicion($libro);
            $cuerpo = $plantilla->dibujar($libro, $medidas);
            $cajas = cajasDeTexto($cuerpo, $plantilla);
            $donde = "{$libro->plantilla}, lomo {$libro->formato->lomo} mm, solapas {$libro->formato->solapas}, {$libro->formato->ancho}×{$libro->formato->alto} mm";
            foreach ($cajas as $indice => $caja) {
                $panel = panelDe($medidas, $caja, $libro);
                if ($panel === null || !dentro($caja, $panel)) {
                    $mal[] = "$donde: «{$caja['texto']}» se sale de su panel";
                }
                foreach (array_slice($cajas, $indice + 1) as $otra) {
                    if (seSolapan($caja, $otra)) {
                        $mal[] = "$donde: «{$caja['texto']}» con «{$otra['texto']}»";
                    }
                }
            }
        }
        sinHallazgos($mal, 'textos fuera de su panel o que se pisan', 8);
    },
];
