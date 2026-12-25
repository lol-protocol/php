<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;

/** Pruebas de los datos del libro: límites, errores y ejemplos. */

return [
    'Libro rechaza los datos que no tienen sentido' => function (): void {
        lanza(InvalidArgumentException::class, fn () => Libro::desdeArray('x', ['autor' => 'A', 'paginas' => 10]));
        rechazaLibro(['plantilla' => 'inexistente']);
        rechazaLibro(['colores' => ['fondo' => '#xyz']]);
        rechazaLibro(['colores' => ['borde' => '#000000']]);
        rechazaLibro(['solapas_mm' => 20]);
        rechazaLibro(['paginas' => null]);
        rechazaLibro(['lomo_direccion' => 'raro']);
    },

    'Libro rechaza un texto que no es UTF-8 válido y un NAN en los números, sin dejar escapar un TypeError' => function (): void {
        rechazaLibro(['titulo' => "El \xff\xfe libro"]);
        rechazaLibro(['solapas_mm' => NAN]);
        rechazaLibro(['paginas' => NAN]);
    },

    'Plantilla::crear rechaza una plantilla que no existe' => function (): void {
        lanza(InvalidArgumentException::class, fn () => Plantilla::crear('inexistente'));
    },

    'Libro pone límites a las medidas y el error nombra el campo' => function (): void {
        $fueraDeLimites = [
            [['formato' => ['ancho_mm' => 5000]], 'ancho_mm'],
            [['formato' => ['alto_mm' => 5000]], 'alto_mm'],
            [['sangrado_mm' => 50], 'sangrado_mm'],
            [['solapas_mm' => 200], 'solapas_mm'], // más anchas que la portada (135 mm)
            [['lomo_mm' => 1000], 'lomo_mm'],
            [['paginas' => 100000], 'paginas'], // un lomo calculado de 5 m
            [['grosor_hoja_mm' => 5], 'grosor_hoja_mm'],
        ];
        foreach ($fueraDeLimites as [$cambios, $campo]) {
            try {
                libroDeEjemplo($cambios);
            } catch (InvalidArgumentException $error) {
                contiene($error->getMessage(), $campo, "el error no nombra '$campo': " . $error->getMessage());
                continue;
            }
            throw new RuntimeException("se aceptó un valor fuera de límites: $campo");
        }

        // Justo en el límite sigue siendo válido.
        libroDeEjemplo(['formato' => ['ancho_mm' => 500, 'alto_mm' => 500], 'sangrado_mm' => 10, 'solapas_mm' => 500, 'lomo_mm' => 150]);
        libroDeEjemplo(['grosor_hoja_mm' => 0.5, 'paginas' => 300]);
    },

    'Un JSON roto nombra el archivo que falla' => function (): void {
        $ruta = sys_get_temp_dir() . '/portadas-svg-roto-' . bin2hex(random_bytes(4)) . '.json';
        escribirArchivo($ruta, '{"titulo": "x",}');
        try {
            Libro::desdeArchivo($ruta);
            throw new RuntimeException('no lanzó con un JSON roto');
        } catch (InvalidArgumentException $error) {
            contiene($error->getMessage(), $ruta, 'el mensaje no nombra el archivo: ' . $error->getMessage());
        } finally {
            unlink($ruta);
        }
    },

    'Los libros de ejemplo se cargan' => function (): void {
        $ejemplos = glob(Rutas::ejemplos(dirname(__DIR__, 2)) . '/*.json') ?: [];
        verdadero(count($ejemplos) >= 2, 'faltan ejemplos');
        foreach ($ejemplos as $ruta) {
            Libro::desdeArchivo($ruta);
        }
    },
];
