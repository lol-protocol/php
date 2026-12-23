<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;
use PortadasSvg\Libro\RutaDeImagen;
use PortadasSvg\Salida\Generador;

/** Pruebas de la imagen y el logo: incrustación, rutas, huella y plantillas sin imagen. */

return [
    'La imagen se incrusta en la portada, el logo en la contratapa, y un archivo malo da error' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            escribirArchivo("$dir/malo.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
            escribirArchivo("$dir/enlace.svg", '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><image xlink:href="http://example.com/x.png"/></svg>');
            escribirArchivo("$dir/bien.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            escribirArchivo("$dir/texto.txt", 'no es una imagen');

            $libro = libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png, 'logo' => "$dir/bien.svg"]);
            Generador::escribir($libro, "$dir/salida");
            $portada = leer("$dir/salida/portada.svg");
            $contratapa = leer("$dir/salida/contratapa.svg");
            contiene($portada, 'xlink:href="data:image/png;base64,', 'la portada lleva la imagen incrustada');
            contiene($contratapa, 'data:image/svg+xml;base64,', 'la contratapa lleva el logo');
            noContiene($portada, 'href="http', 'ningún enlace a archivos de fuera');
            igual([realpath($png), realpath("$dir/bien.svg")], $libro->archivosExternos());

            foreach (['malo.svg', 'enlace.svg', 'texto.txt', 'no-existe.png'] as $archivo) {
                rechazaLibro(['imagen' => "$dir/$archivo"]);
            }
            escribirArchivo("$dir/grande.png", str_repeat('x', 2_100_000));
            rechazaLibro(['imagen' => "$dir/grande.png"]);
        });
    },

    'Las rutas de imagen de un JSON o de una lista se leen desde la carpeta del archivo' => function (): void {
        conCarpeta(static function (string $dir): void {
            pngDePrueba("$dir/foto.png");
            escribirJson("$dir/libro.json", ['titulo' => 'T', 'autor' => 'A', 'paginas' => 100, 'imagen' => 'foto.png']);
            igual(realpath("$dir/foto.png"), Libro::desdeArchivo("$dir/libro.json")->imagen);
            escribirArchivo("$dir/lista.csv", "id,titulo,autor,paginas,imagen,formato,tema,volumen\nuno,T,A,100,foto.png,a5,oscuro,2\n");
            $libros = Lista::leer("$dir/lista.csv", false, sinAvisos());
            igual(realpath("$dir/foto.png"), $libros[0]->imagen);
            aproximado(148.0, $libros[0]->formato->ancho);
            igual('2', $libros[0]->textos->volumen);
        });
    },

    'Las plantillas ilustrada y cartel están y dibujan sin imagen ni adorno' => function (): void {
        igual(true, isset(Plantilla::disponibles()['ilustrada'], Plantilla::disponibles()['cartel']));
        conCarpeta(static function (string $dir): void {
            foreach (['ilustrada', 'cartel'] as $plantilla) {
                $archivos = escribirDeEjemplo(['plantilla' => $plantilla, 'subtitulo' => 'Un subtítulo', 'traductor' => 'Alguien'], "$dir/$plantilla");
                verdadero(in_array('portada.svg', $archivos, true), "$plantilla escribe la portada");
            }
        });
    },

    'Cambiar la imagen de un libro cambia su huella, y el cartel (solo letra) avisa de que no la usa' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            $libro = libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png]);
            $antes = Generador::huella($libro, false);
            escribirArchivo($png, leer($png) . 'cambio');
            verdadero($antes !== Generador::huella($libro, false), 'la huella cambia con la imagen');
            igual([], array_filter(Generador::avisos($libro), static fn (string $a): bool => str_contains($a, 'la imagen no se usa')));
            $otro = libroDeEjemplo(['plantilla' => 'cartel', 'imagen' => $png]);
            igual(1, count(array_filter(Generador::avisos($otro), static fn (string $a): bool => str_contains($a, 'la imagen no se usa'))));
        });
    },
    'El tipo de una imagen sale de su extensión, sin importar las mayúsculas, y lo que no se incrusta no tiene tipo' => static function (): void {
        igual('image/png', RutaDeImagen::tipoDe('/x/foto.PNG'));
        igual('image/jpeg', RutaDeImagen::tipoDe('foto.jpeg'));
        igual('image/svg+xml', RutaDeImagen::tipoDe('logo.Svg'));
        igual(null, RutaDeImagen::tipoDe('foto.bmp'));
        igual(null, RutaDeImagen::tipoDe('sin-extension'));
    },
];
