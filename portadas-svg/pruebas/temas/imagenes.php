<?php

declare(strict_types=1);

use PortadasSvg\Dibujo\Plantilla;
use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;
use PortadasSvg\Salida\Generador;

/** Pruebas de la imagen de la portada y el logo: incrustación, rutas, huella, marca de agua, opacidad y contraste. Las funciones auxiliares están en ../ayudas/. */

/** Un PNG de 1×1, para probar la incrustación sin depender de ningún archivo del repositorio. */
function pngDePrueba(string $ruta): string
{
    file_put_contents($ruta, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true));

    return $ruta;
}

return [
    'La imagen se incrusta en la portada, el logo en la contratapa, y un archivo malo da error' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            file_put_contents("$dir/malo.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
            file_put_contents("$dir/enlace.svg", '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><image xlink:href="http://example.com/x.png"/></svg>');
            file_put_contents("$dir/bien.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            file_put_contents("$dir/texto.txt", 'no es una imagen');

            $libro = libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png, 'logo' => "$dir/bien.svg"]);
            Generador::escribir($libro, "$dir/salida");
            $portada = leer("$dir/salida/portada.svg");
            $contratapa = leer("$dir/salida/contratapa.svg");
            verdadero(str_contains($portada, 'xlink:href="data:image/png;base64,'), 'la portada lleva la imagen incrustada');
            verdadero(str_contains($contratapa, 'data:image/svg+xml;base64,'), 'la contratapa lleva el logo');
            verdadero(!str_contains($portada, 'href="http'), 'ningún enlace a archivos de fuera');
            igual([realpath($png), realpath("$dir/bien.svg")], $libro->archivosExternos());

            foreach (['malo.svg', 'enlace.svg', 'texto.txt', 'no-existe.png'] as $archivo) {
                lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['imagen' => "$dir/$archivo"]));
            }
            file_put_contents("$dir/grande.png", str_repeat('x', 2_100_000));
            lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['imagen' => "$dir/grande.png"]));
        });
    },

    'Las rutas de imagen de un JSON o de una lista se leen desde la carpeta del archivo' => function (): void {
        conCarpeta(static function (string $dir): void {
            pngDePrueba("$dir/foto.png");
            file_put_contents("$dir/libro.json", json_encode(['titulo' => 'T', 'autor' => 'A', 'paginas' => 100, 'imagen' => 'foto.png']));
            igual(realpath("$dir/foto.png"), Libro::desdeArchivo("$dir/libro.json")->imagen);
            file_put_contents("$dir/lista.csv", "id,titulo,autor,paginas,imagen,formato,tema,volumen\nuno,T,A,100,foto.png,a5,oscuro,2\n");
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
                $archivos = Generador::escribir(libroDeEjemplo(['plantilla' => $plantilla, 'subtitulo' => 'Un subtítulo', 'traductor' => 'Alguien']), "$dir/$plantilla");
                verdadero(in_array('portada.svg', $archivos, true), "$plantilla escribe la portada");
            }
        });
    },

    'Cambiar la imagen de un libro cambia su huella, y el cartel (solo letra) avisa de que no la usa' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            $libro = libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png]);
            $antes = Generador::huella($libro, false);
            file_put_contents($png, leer($png) . 'cambio');
            verdadero($antes !== Generador::huella($libro, false), 'la huella cambia con la imagen');
            igual([], array_filter(Generador::avisos($libro), static fn (string $a): bool => str_contains($a, 'la imagen no se usa')));
            $otro = libroDeEjemplo(['plantilla' => 'cartel', 'imagen' => $png]);
            igual(1, count(array_filter(Generador::avisos($otro), static fn (string $a): bool => str_contains($a, 'la imagen no se usa'))));
        });
    },

    'La imagen es marca de agua tenue detrás del texto en clásica, sobria y tipográfica, y no en el cartel' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            foreach (plantillasConAdornos() as $plantilla) {
                Generador::escribir(libroDeEjemplo(['plantilla' => $plantilla, 'imagen' => $png]), "$dir/$plantilla");
                $portada = leer("$dir/$plantilla/portada.svg");
                verdadero(str_contains($portada, '<g opacity="0.25">'), "$plantilla: la imagen va con opacidad 0.25");
                verdadero(strpos($portada, '<image ') < strpos($portada, '<text'), "$plantilla: la imagen va detrás del texto");
                verdadero(!str_contains(leer("$dir/$plantilla/contratapa.svg"), '<image '), "$plantilla: la contratapa no lleva la imagen");
                igual([], array_filter(Generador::avisos(libroDeEjemplo(['plantilla' => $plantilla, 'imagen' => $png])), static fn (string $a): bool => str_contains($a, 'la imagen no se usa')));
            }
            Generador::escribir(libroDeEjemplo(['plantilla' => 'cartel', 'imagen' => $png]), "$dir/cartel");
            verdadero(!str_contains(leer("$dir/cartel/portada.svg"), '<image '), 'el cartel no dibuja la imagen');
            Generador::escribir(libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png]), "$dir/ilustrada");
            igual(1, substr_count(leer("$dir/ilustrada/portada.svg"), '<image '));
            verdadero(!str_contains(leer("$dir/ilustrada/portada.svg"), '<g opacity="0.25">'), 'la ilustrada no la repite como marca de agua');
        });
    },

    'imagen_opacidad cambia la marca de agua, y fuera de 0 a 1 da error' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            aproximado(0.25, libroDeEjemplo(['imagen' => $png])->imagenOpacidad);
            Generador::escribir(libroDeEjemplo(['imagen' => $png, 'imagen_opacidad' => 0.6]), "$dir/salida");
            verdadero(str_contains(leer("$dir/salida/portada.svg"), '<g opacity="0.6">'), 'la marca usa la opacidad pedida');
            foreach ([-0.1, 1.5, 'mucha'] as $malo) {
                lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['imagen' => $png, 'imagen_opacidad' => $malo]));
            }
            file_put_contents("$dir/lista.csv", "id,titulo,autor,paginas,imagen,imagen_opacidad\nuno,T,A,100,foto.png,\"0,4\"\n");
            $libros = Lista::leer("$dir/lista.csv", false, sinAvisos());
            aproximado(0.4, $libros[0]->imagenOpacidad);
        });
    },

    'El generador avisa si el texto no se lee sobre la marca de agua, y mide con la opacidad del libro' => function (): void {
        conCarpeta(static function (string $dir): void {
            $sinContraste = static fn (Libro $libro): array => array_values(array_filter(Generador::avisos($libro), static fn (string $a): bool => str_contains($a, 'marca de agua')));
            file_put_contents("$dir/vector.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            igual(1, count($sinContraste(libroDeEjemplo(['imagen' => "$dir/vector.svg"]))));
            igual([], $sinContraste(libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => "$dir/vector.svg"])));
            if (!function_exists('imagecreatetruecolor')) {
                return;
            }
            $negra = imagecreatetruecolor(20, 20);
            verdadero($negra !== false, 'gd crea una imagen');
            imagepng($negra, "$dir/negra.png");
            $blanca = imagecreatetruecolor(20, 20);
            imagefill($blanca, 0, 0, 0xFFFFFF);
            imagepng($blanca, "$dir/blanca.png");
            // Texto oscuro de la clásica sobre un fondo crema: una imagen negra a plena opacidad lo borra; a 25 % apenas lo toca.
            $aviso = $sinContraste(libroDeEjemplo(['imagen' => "$dir/negra.png", 'imagen_opacidad' => 1]));
            igual(1, count($aviso));
            verdadero(str_contains($aviso[0], '100 %'), 'dice cuánta portada pierde contraste: ' . $aviso[0]);
            igual([], $sinContraste(libroDeEjemplo(['imagen' => "$dir/negra.png", 'imagen_opacidad' => 0.1])));
            igual([], $sinContraste(libroDeEjemplo(['imagen' => "$dir/blanca.png", 'imagen_opacidad' => 1])));
        });
    },

    'El cartel lleva la colección arriba y una franja de acento en la contratapa, y la ilustrada sin imagen dibuja anillos' => function (): void {
        conCarpeta(static function (string $dir): void {
            Generador::escribir(libroDeEjemplo(['plantilla' => 'cartel', 'coleccion' => 'Clásicos', 'volumen' => '2', 'editorial' => 'Ed']), "$dir/cartel");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'cartel']), "$dir/cartel-sin");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'ilustrada', 'tradicion' => 'griega']), "$dir/ilustrada");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'ilustrada']), "$dir/ilustrada-sin");
            $portada = leer("$dir/cartel/portada.svg");
            verdadero(str_contains($portada, '<line '), 'la cabecera lleva su regla');
            verdadero(!str_contains(leer("$dir/cartel-sin/portada.svg"), '<line '), 'sin colección ni volumen no hay cabecera');
            // El pie del cartel solo lleva la editorial: la colección no se repite abajo.
            verdadero(str_contains($portada, 'CLÁSICOS · VOL. 2') && !str_contains($portada, 'Clásicos'), 'la colección va arriba en mayúsculas y no se repite abajo');
            $acento = libroDeEjemplo(['plantilla' => 'cartel'])->colores['acento'];
            verdadero(str_contains(leer("$dir/cartel/contratapa.svg"), 'fill="' . $acento . '"'), 'la contratapa lleva la franja de acento');
            // Dos anillos, y un punto en el centro si no hay emblema de tradición.
            igual(2, substr_count(leer("$dir/ilustrada/portada.svg"), '<circle '));
            igual(3, substr_count(leer("$dir/ilustrada-sin/portada.svg"), '<circle '));
        });
    },
];
