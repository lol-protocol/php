<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;

/** Pruebas de lo que escribe el CLI: la hoja de contactos y los fallos de escritura. */

return [
    'El CLI escribe una hoja de contactos con todas las portadas, en SVG puro' => function (): void {
        conCarpeta(static function (string $dir): void {
            $filas = "id,titulo,autor,paginas\n";
            for ($i = 1; $i <= 8; $i++) {
                $filas .= "libro-$i,Título $i & más,Autor $i,100\n";
            }
            escribirArchivo("$dir/lista.csv", $filas);
            [$codigo] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/salida", '--indice']);
            igual(0, $codigo);
            $svg = leer("$dir/salida/indice.svg");
            documentoDeTexto($svg, 'el índice');
            cuenta(8, $svg, '<image ');
            contiene($svg, 'xlink:href="libro-8/portada.svg"', 'cada miniatura apunta a su portada');
            contiene($svg, 'Título 1 &amp; más', 'los títulos van escapados');
            verdadero(!str_contains($svg, '<script') && !str_contains($svg, '<foreignObject'), 'sin scripts ni HTML');
            [, $ayuda] = correrCli(['--help']);
            contiene($ayuda, '--indice', 'la ayuda describe --indice');
        });
    },

    'Si no se puede escribir la hoja, el manifiesto o la carpeta de salida, el CLI sale con 1 y lo dice, sin avisos de PHP' => function (): void {
        conCarpeta(static function (string $dir): void {
            $libro = Rutas::ejemplos(dirname(__DIR__, 2)) . '/platon-apologia.json';
            // Un directorio donde iría el archivo: file_put_contents falla, y eso no puede pasar por escrito.
            foreach (['indice.svg' => '--indice', 'manifiesto.json' => '--manifiesto'] as $archivo => $opcion) {
                mkdir("$dir/salida-$archivo/$archivo", 0777, true);
                [$codigo, , $errores] = correrCli([$libro, $opcion, "--salida=$dir/salida-$archivo"]);
                igual(1, $codigo);
                contiene($errores, "No se pudo escribir $dir/salida-$archivo/$archivo", "$archivo: el error dice qué no se pudo escribir");
                noContiene($errores, 'Warning', "$archivo: sin aviso de PHP");
            }
            // Una carpeta de salida que cuelga de un archivo: no se puede crear.
            escribirArchivo("$dir/archivo", 'x');
            [$codigo, , $errores] = correrCli([$libro, "--salida=$dir/archivo/dentro"]);
            igual(1, $codigo);
            verdadero(str_contains($errores, 'No se pudo crear la carpeta') && !str_contains($errores, 'Warning'), 'carpeta imposible: un solo error, en español');
        });
    },
];
