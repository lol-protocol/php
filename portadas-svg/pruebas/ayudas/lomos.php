<?php

declare(strict_types=1);

use PortadasSvg\Libro\Libro;

/** Libros de prueba para el lomo y las solapas: todas las plantillas, varios anchos de lomo, solapas y formatos. */

/**
 * Los libros de textos largos con cada ancho de lomo (justo en el mínimo del texto y del motivo, y ancho), con y sin
 * solapas y en tres formatos, con una categoría, una tradición y un volumen para que el lomo lleve de todo.
 *
 * @return list<Libro>
 */
function librosDeLomoYSolapas(): array
{
    $libros = [];
    foreach (todasLasPlantillas() as $plantilla) {
        foreach ([3.0, 5.0, 12.0, 60.0] as $lomo) {
            foreach ([0.0, 90.0] as $solapas) {
                foreach (['novela', 'bolsillo', 'a6'] as $formato) {
                    $libros[] = libroLargo($plantilla, $solapas, [
                        'lomo_mm' => $lomo, 'formato' => $formato, 'categoria' => 'filosofia', 'tradicion' => 'griega', 'volumen' => '7',
                    ]);
                }
            }
        }
    }

    return $libros;
}
