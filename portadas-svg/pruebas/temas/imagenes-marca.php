<?php

declare(strict_types=1);

use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;
use PortadasSvg\Salida\Generador;

/** Pruebas de la imagen como marca de agua: opacidad, contraste y el cartel con colección. */

return [
    'La imagen es marca de agua tenue detrás del texto en clásica, sobria y tipográfica, y no en el cartel' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            foreach (plantillasConAdornos() as $plantilla) {
                escribirDeEjemplo(['plantilla' => $plantilla, 'imagen' => $png], "$dir/$plantilla");
                $portada = leer("$dir/$plantilla/portada.svg");
                contiene($portada, '<g opacity="0.25">', "$plantilla: la imagen va con opacidad 0.25");
                verdadero(strpos($portada, '<image ') < strpos($portada, '<text'), "$plantilla: la imagen va detrás del texto");
                noContiene(leer("$dir/$plantilla/contratapa.svg"), '<image ', "$plantilla: la contratapa no lleva la imagen");
                igual([], array_filter(Generador::avisos(libroDeEjemplo(['plantilla' => $plantilla, 'imagen' => $png])), static fn (string $a): bool => str_contains($a, 'la imagen no se usa')));
            }
            escribirDeEjemplo(['plantilla' => 'cartel', 'imagen' => $png], "$dir/cartel");
            noContiene(leer("$dir/cartel/portada.svg"), '<image ', 'el cartel no dibuja la imagen');
            escribirDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png], "$dir/ilustrada");
            cuenta(1, leer("$dir/ilustrada/portada.svg"), '<image ');
            noContiene(leer("$dir/ilustrada/portada.svg"), '<g opacity="0.25">', 'la ilustrada no la repite como marca de agua');
        });
    },

    'imagen_opacidad cambia la marca de agua, y fuera de 0 a 1 da error' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            aproximado(0.25, libroDeEjemplo(['imagen' => $png])->imagenOpacidad);
            contiene(svgDeEjemplo(['imagen' => $png, 'imagen_opacidad' => 0.6]), '<g opacity="0.6">', 'la marca usa la opacidad pedida');
            foreach ([-0.1, 1.5, 'mucha'] as $malo) {
                rechazaLibro(['imagen' => $png, 'imagen_opacidad' => $malo]);
            }
            escribirArchivo("$dir/lista.csv", "id,titulo,autor,paginas,imagen,imagen_opacidad\nuno,T,A,100,foto.png,\"0,4\"\n");
            $libros = Lista::leer("$dir/lista.csv", false, sinAvisos());
            aproximado(0.4, $libros[0]->imagenOpacidad);
        });
    },

    'El generador avisa si el texto no se lee sobre la marca de agua, y mide con la opacidad del libro' => function (): void {
        conCarpeta(static function (string $dir): void {
            $sinContraste = static fn (Libro $libro): array => array_values(array_filter(Generador::avisos($libro), static fn (string $a): bool => str_contains($a, 'marca de agua')));
            escribirArchivo("$dir/vector.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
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
            contiene($aviso[0], '100 %', 'dice cuánta portada pierde contraste: ' . $aviso[0]);
            igual([], $sinContraste(libroDeEjemplo(['imagen' => "$dir/negra.png", 'imagen_opacidad' => 0.1])));
            igual([], $sinContraste(libroDeEjemplo(['imagen' => "$dir/blanca.png", 'imagen_opacidad' => 1])));
        });
    },

    'El cartel lleva la colección arriba y una franja de acento en la contratapa, y la ilustrada sin imagen dibuja anillos' => function (): void {
        $cartel = ['plantilla' => 'cartel'];
        $portada = svgDeEjemplo($cartel + ['coleccion' => 'Clásicos', 'volumen' => '2', 'editorial' => 'Ed']);
        contiene($portada, '<line ', 'la cabecera lleva su regla');
        noContiene(svgDeEjemplo($cartel), '<line ', 'sin colección ni volumen no hay cabecera');
        // El pie del cartel solo lleva la editorial: la colección no se repite abajo.
        verdadero(str_contains($portada, 'CLÁSICOS · VOL. 2') && !str_contains($portada, 'Clásicos'), 'la colección va arriba en mayúsculas y no se repite abajo');
        $acento = libroDeEjemplo($cartel)->colores['acento'];
        contiene(svgDeEjemplo($cartel + ['coleccion' => 'Clásicos', 'volumen' => '2', 'editorial' => 'Ed'], 'contratapa'), 'fill="' . $acento . '"', 'la contratapa lleva la franja de acento');
        // Dos anillos, y un punto en el centro si no hay emblema de tradición.
        cuenta(2, svgDeEjemplo(['plantilla' => 'ilustrada', 'tradicion' => 'griega']), '<circle ');
        cuenta(3, svgDeEjemplo(['plantilla' => 'ilustrada']), '<circle ');
    },
];
