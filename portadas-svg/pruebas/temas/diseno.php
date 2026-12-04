<?php

declare(strict_types=1);

/** Pruebas del diseño: formatos con nombre, tema, volumen, imagen, logo y las plantillas ilustrada y cartel. Las funciones auxiliares están en ../ayudas.php. */

use PortadasSvg\Color;
use PortadasSvg\Generador;
use PortadasSvg\Libro;
use PortadasSvg\Lista;
use PortadasSvg\Fuentes;
use PortadasSvg\Plantilla;
use PortadasSvg\TextoATrazos;

/** Un PNG de 1×1, para probar la incrustación sin depender de ningún archivo del repositorio. */
function pngDePrueba(string $ruta): string
{
    file_put_contents($ruta, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true));

    return $ruta;
}

return [
    'Un formato con nombre da las medidas, y uno que no existe da error' => function (): void {
        $libro = libroDeEjemplo(['formato' => 'Bolsillo']);
        aproximado(110.0, $libro->formato->ancho);
        aproximado(178.0, $libro->formato->alto);
        foreach (Libro::FORMATOS as $nombre => [$ancho, $alto]) {
            aproximado($ancho, libroDeEjemplo(['formato' => $nombre])->formato->ancho);
            aproximado($alto, libroDeEjemplo(['formato' => $nombre])->formato->alto);
        }
        lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['formato' => 'gigante']));
        // El formato como objeto con medidas sigue valiendo.
        aproximado(120.0, libroDeEjemplo(['formato' => ['ancho_mm' => 120, 'alto_mm' => 190]])->formato->ancho);
    },

    'El tema pone la paleta clara u oscura, y uno desconocido da error' => function (): void {
        $claro = libroDeEjemplo(['tema' => 'claro', 'plantilla' => 'sobria', 'categoria' => 'filosofia']);
        $oscuro = libroDeEjemplo(['tema' => 'oscuro', 'plantilla' => 'clasica', 'categoria' => 'filosofia']);
        verdadero(Color::esClaro($claro->colores['fondo']), 'el tema claro tiene fondo claro, aunque la plantilla sea oscura');
        verdadero(!Color::esClaro($oscuro->colores['fondo']), 'el tema oscuro tiene fondo oscuro, aunque la plantilla sea clara');
        foreach ([$claro, $oscuro] as $libro) {
            verdadero(Color::contraste($libro->colores['fondo'], $libro->colores['texto']) >= 7.0, 'el texto se lee bien en el tema');
            verdadero(Color::contraste($libro->colores['fondo'], $libro->colores['acento']) >= 3.0, 'el acento se ve en el tema');
        }
        // Sin categoría, el tema también vale.
        verdadero(!Color::esClaro(libroDeEjemplo(['tema' => 'oscuro'])->colores['fondo']), 'el tema oscuro sin categoría');
        lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['tema' => 'sepia']));
    },

    'El volumen va en el pie y en el lomo: en grande si es ancho, y en el texto girado si es estrecho' => function (): void {
        conCarpeta(static function (string $dir): void {
            $leer = static fn (string $ruta): string => (string) file_get_contents($ruta);
            Generador::escribir(libroDeEjemplo(['volumen' => '3', 'coleccion' => 'Clásicos', 'editorial' => 'Ed']), "$dir/ancho");
            Generador::escribir(libroDeEjemplo(['volumen' => '3', 'lomo_mm' => 4]), "$dir/estrecho");
            Generador::escribir(libroDeEjemplo(['volumen' => '3', 'lomo_mm' => 4, 'idioma' => 'fr']), "$dir/fr");
            Generador::escribir(libroDeEjemplo(['coleccion' => 'Clásicos']), "$dir/sin");
            verdadero(str_contains($leer("$dir/ancho/contratapa.svg"), 'Clásicos · Vol. 3'), 'el pie lleva colección y volumen');
            verdadero(str_contains($leer("$dir/ancho/lomo.svg"), '>3</tspan>') && !str_contains($leer("$dir/ancho/lomo.svg"), 'Vol.'), 'el lomo ancho lleva el número en grande');
            verdadero(str_contains($leer("$dir/estrecho/lomo.svg"), 'Vol. 3'), 'el lomo estrecho lo lleva en el texto');
            verdadero(str_contains($leer("$dir/fr/lomo.svg"), 'T. 3'), 'en francés es «T. 3»');
            verdadero(!str_contains($leer("$dir/sin/lomo.svg"), 'Vol.') && !str_contains($leer("$dir/sin/lomo.svg"), '<tspan'), 'sin volumen no se escribe nada');
        });
    },

    'El logo va abajo del lomo ancho, y el motivo sube sobre él' => function (): void {
        conCarpeta(static function (string $dir): void {
            file_put_contents("$dir/logo.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            Generador::escribir(libroDeEjemplo(['logo' => "$dir/logo.svg", 'categoria' => 'filosofia']), "$dir/ancho");
            Generador::escribir(libroDeEjemplo(['logo' => "$dir/logo.svg", 'lomo_mm' => 4]), "$dir/estrecho");
            Generador::escribir(libroDeEjemplo(['categoria' => 'filosofia']), "$dir/sin");
            $ancho = (string) file_get_contents("$dir/ancho/lomo.svg");
            verdadero(str_contains($ancho, '<image '), 'el lomo ancho lleva el logo');
            verdadero(!str_contains((string) file_get_contents("$dir/estrecho/lomo.svg"), '<image '), 'el estrecho no');
            verdadero(strlen($ancho) > strlen((string) file_get_contents("$dir/sin/lomo.svg")), 'el logo y el motivo conviven');
        });
    },

    'La imagen se incrusta en la portada, el logo en la contratapa, y un archivo malo da error' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            file_put_contents("$dir/malo.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
            file_put_contents("$dir/enlace.svg", '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><image xlink:href="http://example.com/x.png"/></svg>');
            file_put_contents("$dir/bien.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            file_put_contents("$dir/texto.txt", 'no es una imagen');

            $libro = libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png, 'logo' => "$dir/bien.svg"]);
            Generador::escribir($libro, "$dir/salida");
            $portada = (string) file_get_contents("$dir/salida/portada.svg");
            $contratapa = (string) file_get_contents("$dir/salida/contratapa.svg");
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
            $libros = Lista::leer("$dir/lista.csv", false, static function (string $mensaje): void {
            });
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
            file_put_contents($png, (string) file_get_contents($png) . 'cambio');
            verdadero($antes !== Generador::huella($libro, false), 'la huella cambia con la imagen');
            igual([], array_filter(Generador::avisos($libro), static fn (string $a): bool => str_contains($a, 'la imagen no se usa')));
            $otro = libroDeEjemplo(['plantilla' => 'cartel', 'imagen' => $png]);
            igual(1, count(array_filter(Generador::avisos($otro), static fn (string $a): bool => str_contains($a, 'la imagen no se usa'))));
        });
    },

    'Un párrafo que se lee de derecha a izquierda se alinea al borde derecho de su caja' => function (): void {
        conCarpeta(static function (string $dir): void {
            mkdir("$dir/extra", 0777, true);
            file_put_contents("$dir/extra/rtl.formas.json", json_encode([
                'אב' => [1200, 1, [[0, 0, 'M0 0L100 0L100 -100Z']]],
                'גד' => [1000, 1, [[0, 0, 'M0 0L300 0L300 -100Z']]],
            ], JSON_UNESCAPED_UNICODE));
            try {
                Fuentes::usarExtras("$dir/extra");
                verdadero(TextoATrazos::esDerechaAIzquierda('אב גד'), 'dos palabras de derecha a izquierda');
                verdadero(TextoATrazos::esDerechaAIzquierda('אב Hola'), 'manda la primera palabra con dirección');
                verdadero(!TextoATrazos::esDerechaAIzquierda('Hola אב'), 'empieza en izquierda a derecha');
                verdadero(!TextoATrazos::esDerechaAIzquierda('12 (3)'), 'sin palabras no hay dirección');
                verdadero(!TextoATrazos::esDerechaAIzquierda(''), 'vacío no cuenta');
                Generador::escribir(libroDeEjemplo(['contratapa' => 'אב גד', 'cita' => '']), "$dir/rtl", true);
                Generador::escribir(libroDeEjemplo(['contratapa' => 'Hola mundo']), "$dir/ltr", true);
                $traslado = static function (string $ruta): float {
                    preg_match_all('/translate\(([\d.]+) /', (string) file_get_contents($ruta), $m);

                    return $m[1] === [] ? 0.0 : (float) max(array_map('floatval', $m[1]));
                };
                // En la contratapa, el párrafo de derecha a izquierda empieza (en x) más a la derecha que el de izquierda a derecha.
                verdadero($traslado("$dir/rtl/contratapa.svg") > $traslado("$dir/ltr/contratapa.svg"), 'el texto hebreo no se alineó a la derecha');
            } finally {
                Fuentes::usarExtras(__DIR__ . '/../../fuentes/extra');
            }
        });
    },

    'El CLI escribe una hoja de contactos con todas las portadas, en SVG puro' => function (): void {
        conCarpeta(static function (string $dir): void {
            $filas = "id,titulo,autor,paginas\n";
            for ($i = 1; $i <= 8; $i++) {
                $filas .= "libro-$i,Título $i & más,Autor $i,100\n";
            }
            file_put_contents("$dir/lista.csv", $filas);
            [$codigo] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/salida", '--indice']);
            igual(0, $codigo);
            $svg = (string) file_get_contents("$dir/salida/indice.svg");
            $doc = new DOMDocument();
            verdadero($doc->loadXML($svg) !== false, 'el índice es XML válido');
            igual(8, substr_count($svg, '<image '));
            verdadero(str_contains($svg, 'xlink:href="libro-8/portada.svg"'), 'cada miniatura apunta a su portada');
            verdadero(str_contains($svg, 'Título 1 &amp; más'), 'los títulos van escapados');
            verdadero(!str_contains($svg, '<script') && !str_contains($svg, '<foreignObject'), 'sin scripts ni HTML');
            [, $ayuda] = correrCli(['--help']);
            verdadero(str_contains($ayuda, '--indice'), 'la ayuda describe --indice');
        });
    },

    'Si no se puede escribir la hoja, el manifiesto o la carpeta de salida, el CLI sale con 1 y lo dice, sin avisos de PHP' => function (): void {
        conCarpeta(static function (string $dir): void {
            $libro = dirname(__DIR__, 2) . '/ejemplos/platon-apologia.json';
            // Un directorio donde iría el archivo: file_put_contents falla, y eso no puede pasar por escrito.
            foreach (['indice.svg' => '--indice', 'manifiesto.json' => '--manifiesto'] as $archivo => $opcion) {
                mkdir("$dir/salida-$archivo/$archivo", 0777, true);
                [$codigo, , $errores] = correrCli([$libro, $opcion, "--salida=$dir/salida-$archivo"]);
                igual(1, $codigo);
                verdadero(str_contains($errores, "No se pudo escribir $dir/salida-$archivo/$archivo"), "$archivo: el error dice qué no se pudo escribir");
                verdadero(!str_contains($errores, 'Warning'), "$archivo: sin aviso de PHP");
            }
            // Una carpeta de salida que cuelga de un archivo: no se puede crear.
            file_put_contents("$dir/archivo", 'x');
            [$codigo, , $errores] = correrCli([$libro, "--salida=$dir/archivo/dentro"]);
            igual(1, $codigo);
            verdadero(str_contains($errores, 'No se pudo crear la carpeta') && !str_contains($errores, 'Warning'), 'carpeta imposible: un solo error, en español');
        });
    },

    'Una opción con valor escrita sin su «=» dice qué le falta, no que no existe' => function (): void {
        foreach (['--salida', '--lista', '--extra', '--interruptores'] as $opcion) {
            [$codigo, , $errores] = correrCli(['ejemplos/platon-apologia.json', $opcion]);
            igual(2, $codigo);
            verdadero(str_contains($errores, "$opcion necesita su valor") && !str_contains($errores, 'desconocida'), "$opcion: dice que falta el valor");
        }
        [, , $errores] = correrCli(['--nada']);
        verdadero(str_contains($errores, 'Opción desconocida: --nada'), 'una opción que no existe sigue siendo desconocida');
    },

    'La imagen es marca de agua tenue detrás del texto en clásica, sobria y tipográfica, y no en el cartel' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            foreach (['clasica', 'sobria', 'tipografica'] as $plantilla) {
                Generador::escribir(libroDeEjemplo(['plantilla' => $plantilla, 'imagen' => $png]), "$dir/$plantilla");
                $portada = (string) file_get_contents("$dir/$plantilla/portada.svg");
                verdadero(str_contains($portada, '<g opacity="0.25">'), "$plantilla: la imagen va con opacidad 0.25");
                verdadero(strpos($portada, '<image ') < strpos($portada, '<text'), "$plantilla: la imagen va detrás del texto");
                verdadero(!str_contains((string) file_get_contents("$dir/$plantilla/contratapa.svg"), '<image '), "$plantilla: la contratapa no lleva la imagen");
                igual([], array_filter(Generador::avisos(libroDeEjemplo(['plantilla' => $plantilla, 'imagen' => $png])), static fn (string $a): bool => str_contains($a, 'la imagen no se usa')));
            }
            Generador::escribir(libroDeEjemplo(['plantilla' => 'cartel', 'imagen' => $png]), "$dir/cartel");
            verdadero(!str_contains((string) file_get_contents("$dir/cartel/portada.svg"), '<image '), 'el cartel no dibuja la imagen');
            Generador::escribir(libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $png]), "$dir/ilustrada");
            igual(1, substr_count((string) file_get_contents("$dir/ilustrada/portada.svg"), '<image '));
            verdadero(!str_contains((string) file_get_contents("$dir/ilustrada/portada.svg"), '<g opacity="0.25">'), 'la ilustrada no la repite como marca de agua');
        });
    },

    'imagen_opacidad cambia la marca de agua, y fuera de 0 a 1 da error' => function (): void {
        conCarpeta(static function (string $dir): void {
            $png = pngDePrueba("$dir/foto.png");
            aproximado(0.25, libroDeEjemplo(['imagen' => $png])->imagenOpacidad);
            Generador::escribir(libroDeEjemplo(['imagen' => $png, 'imagen_opacidad' => 0.6]), "$dir/salida");
            verdadero(str_contains((string) file_get_contents("$dir/salida/portada.svg"), '<g opacity="0.6">'), 'la marca usa la opacidad pedida');
            foreach ([-0.1, 1.5, 'mucha'] as $malo) {
                lanza(InvalidArgumentException::class, static fn () => libroDeEjemplo(['imagen' => $png, 'imagen_opacidad' => $malo]));
            }
            file_put_contents("$dir/lista.csv", "id,titulo,autor,paginas,imagen,imagen_opacidad\nuno,T,A,100,foto.png,\"0,4\"\n");
            $libros = Lista::leer("$dir/lista.csv", false, static function (string $mensaje): void {
            });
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

    'El bidi ordena números, espacios y paréntesis entre palabras de derecha a izquierda' => function (): void {
        $formas = ['אב' => [1, true, []], 'גד' => [1, true, []]];
        $orden = static function (array $trozos) use ($formas): array {
            $metodo = new ReflectionMethod(TextoATrazos::class, 'enOrdenVisual');

            $resultado = $metodo->invoke(new TextoATrazos(), $trozos, $formas);

            return is_array($resultado) ? array_values($resultado) : [];
        };
        // Un número entre dos palabras se queda entre ellas, y el orden de lectura es de derecha a izquierda.
        igual(['גד', ' ', '12', ' ', 'אב'], $orden(['אב', ' ', '12', ' ', 'גד']));
        // Una palabra de izquierda a derecha en medio de un párrafo de derecha a izquierda ocupa su sitio de lectura.
        igual(['גד', ' ', 'Hola', ' ', 'אב'], $orden(['אב', ' ', 'Hola', ' ', 'גד']));
        // Los paréntesis se espejan: el que abre queda a la derecha, con la forma del que cierra.
        igual(['(', 'אב', ')'], $orden(['(', 'אב', ')']));
        igual(['(', 'גד', ' ', 'אב', ')'], $orden(['(', 'אב', ' ', 'גד', ')']));
        // Un párrafo de izquierda a derecha con una palabra hebrea no cambia de sitio sus tramos.
        igual(['Hola', ' ', 'אב', ' ', 'fin'], $orden(['Hola', ' ', 'אב', ' ', 'fin']));
        igual(['Hola', ' ', '12'], $orden(['Hola', ' ', '12']));
        // Sin palabras de derecha a izquierda no se toca nada, ni siquiera los paréntesis.
        igual(['(', 'a', ')'], $orden(['(', 'a', ')']));
    },

    'El cartel lleva la colección arriba y una franja de acento en la contratapa, y la ilustrada sin imagen dibuja anillos' => function (): void {
        conCarpeta(static function (string $dir): void {
            Generador::escribir(libroDeEjemplo(['plantilla' => 'cartel', 'coleccion' => 'Clásicos', 'volumen' => '2', 'editorial' => 'Ed']), "$dir/cartel");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'cartel']), "$dir/cartel-sin");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'ilustrada', 'tradicion' => 'griega']), "$dir/ilustrada");
            Generador::escribir(libroDeEjemplo(['plantilla' => 'ilustrada']), "$dir/ilustrada-sin");
            $leer = static fn (string $ruta): string => (string) file_get_contents($ruta);
            $portada = $leer("$dir/cartel/portada.svg");
            verdadero(str_contains($portada, '<line '), 'la cabecera lleva su regla');
            verdadero(!str_contains($leer("$dir/cartel-sin/portada.svg"), '<line '), 'sin colección ni volumen no hay cabecera');
            // El pie del cartel solo lleva la editorial: la colección no se repite abajo.
            verdadero(str_contains($portada, 'CLÁSICOS · VOL. 2') && !str_contains($portada, 'Clásicos'), 'la colección va arriba en mayúsculas y no se repite abajo');
            $acento = libroDeEjemplo(['plantilla' => 'cartel'])->colores['acento'];
            verdadero(str_contains($leer("$dir/cartel/contratapa.svg"), 'fill="' . $acento . '"'), 'la contratapa lleva la franja de acento');
            // Dos anillos, y un punto en el centro si no hay emblema de tradición.
            igual(2, substr_count($leer("$dir/ilustrada/portada.svg"), '<circle '));
            igual(3, substr_count($leer("$dir/ilustrada-sin/portada.svg"), '<circle '));
        });
    },
];
