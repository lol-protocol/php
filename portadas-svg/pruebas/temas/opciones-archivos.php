<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Archivos;
use PortadasSvg\Salida\Generador;

/** Pruebas de Archivos, de la escritura segura del generador y de los SVG que no se incrustan. */

return [
    'Archivos crea carpetas, escribe, lee y borra, y dice en español lo que falla' => function (): void {
        conCarpeta(static function (string $dir): void {
            Archivos::crearCarpeta("$dir/a/b");
            Archivos::guardar("$dir/a/b/x.txt", 'hola');
            igual('hola', Archivos::leerONulo("$dir/a/b/x.txt"));
            igual(null, Archivos::leerONulo("$dir/a/b/no-existe.txt"));
            Archivos::borrar("$dir/a/b/x.txt");
            verdadero(!is_file("$dir/a/b/x.txt"), 'borrado');
            Archivos::borrar("$dir/a/b/x.txt"); // borrar lo que no existe no es un error
            escribirArchivo("$dir/archivo", 'x');
            lanza(RuntimeException::class, static fn () => Archivos::crearCarpeta("$dir/archivo/dentro"));
            lanza(RuntimeException::class, static fn () => Archivos::guardar("$dir/no-existe/x.txt", 'x'));
        });
    },

    'Generador no crea la carpeta ni toca la que hay si algo falla al dibujar' => function (): void {
        conCarpeta(static function (string $dir): void {
            $imagen = "$dir/foto.svg";
            escribirArchivo($imagen, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>');
            $libro = libroDeEjemplo(['plantilla' => 'ilustrada', 'imagen' => $imagen]);
            $archivos = Generador::escribir($libro, "$dir/escrito");
            verdadero(in_array(Generador::RESUMEN, $archivos, true) && is_file("$dir/escrito/" . Generador::RESUMEN), 'el resumen va con las piezas');
            $antes = (string) file_get_contents("$dir/escrito/portada.svg");

            // Con la imagen borrada, el libro ya no se puede dibujar: la carpeta nueva no aparece y la vieja no cambia.
            unlink($imagen);
            lanza(RuntimeException::class, static fn () => Generador::escribir($libro, "$dir/nuevo"));
            verdadero(!is_dir("$dir/nuevo"), 'no se creó la carpeta');
            lanza(RuntimeException::class, static fn () => Generador::escribir($libro, "$dir/escrito"));
            igual($antes, (string) file_get_contents("$dir/escrito/portada.svg"));
        });
    },

    'Un SVG no se incrusta si carga algo de fuera o trae scripts, de cualquier forma' => function (): void {
        conCarpeta(static function (string $dir): void {
            $svg = static fn (string $dentro): string => '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10">' . $dentro . '</svg>';
            $malos = [
                'script' => '<script>alert(1)</script>',
                'manejador' => '<rect width="1" height="1" onload="alert(1)"/>',
                'enlace' => '<image xlink:href="http://example.com/x.png"/>',
                'url en el estilo' => '<rect width="1" height="1" style="fill:url(http://example.com/x.svg#a)"/>',
                'import' => '<style>@import "http://example.com/x.css";</style>',
                'entidad' => '<!ENTITY x SYSTEM "file:///etc/passwd">',
                'javascript' => '<a xlink:href="javascript:alert(1)"><rect width="1" height="1"/></a>',
            ];
            foreach ($malos as $nombre => $dentro) {
                escribirArchivo("$dir/$nombre.svg", $svg($dentro));
                rechazaLibro(['imagen' => "$dir/$nombre.svg"]);
            }
            // Lo que no carga nada de fuera sí vale: referencias internas y datos incrustados.
            escribirArchivo("$dir/bien.svg", $svg('<defs><linearGradient id="g"><stop offset="0"/></linearGradient></defs><rect width="10" height="10" fill="url(#g)"/><use xlink:href="#g"/>'));
            verdadero(libroDeEjemplo(['imagen' => "$dir/bien.svg"])->imagen !== null, 'un SVG con referencias internas vale');
        });
    },
];
