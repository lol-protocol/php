<?php

declare(strict_types=1);

use PortadasSvg\Apoyo\Rutas;
use PortadasSvg\Cli\Cli;
use PortadasSvg\Libro\Libro;

/** Pruebas de la línea de comandos: uso, errores, ejemplos, lista, incremental, manifiesto y códigos de salida. Las funciones auxiliares están en ../ayudas/. */

return [
    'Un JSON que es una lista o un valor suelto no se acepta como libro' => function (): void {
        foreach (['[1, 2, 3]', '"texto"', '42'] as $contenido) {
            $ruta = sys_get_temp_dir() . '/portadas-svg-lista-' . bin2hex(random_bytes(4)) . '.json';
            file_put_contents($ruta, $contenido);
            try {
                Libro::desdeArchivo($ruta);
                throw new RuntimeException("se aceptó $contenido como libro");
            } catch (InvalidArgumentException $error) {
                verdadero(str_contains($error->getMessage(), 'debe ser un objeto'), 'el mensaje no explica que debe ser un objeto: ' . $error->getMessage());
            } finally {
                unlink($ruta);
            }
        }
    },

    'El CLI explica el uso y rechaza lo que no entiende' => function (): void {
        [$codigo, $salida] = correrCli(['--help']);
        igual(0, $codigo);
        verdadero(str_contains($salida, 'Uso:'), '--help no imprime el uso');

        [$codigo, , $errores] = correrCli(['--nada']);
        igual(2, $codigo);
        verdadero(str_contains($errores, '--nada'), 'el error no nombra la opción desconocida');

        igual(2, correrCli(['--salida='])[0]);
        igual(2, correrCli([])[0]);
        igual(2, correrCli(['--comprobar', 'libro.json'])[0]);

        [$codigo, , $errores] = correrCli(['/no/existe.json']);
        igual(3, $codigo);
        verdadero(str_contains($errores, '/no/existe.json'), 'el error no nombra el archivo');
        verdadero(!str_contains($errores, 'Failed to open'), 'se coló un aviso de PHP');
    },

    'Dos libros con el mismo nombre de archivo se rechazan sin escribir nada' => function (): void {
        conCarpeta(function (string $dir): void {
            mkdir("$dir/a", 0777, true);
            mkdir("$dir/b", 0777, true);
            file_put_contents("$dir/a/libro.json", '{"titulo":"A","autor":"X","paginas":100}');
            file_put_contents("$dir/b/libro.json", '{"titulo":"B","autor":"Y","paginas":100}');

            $errores = '';
            $codigo = Cli::ejecutar(
                ["$dir/a/libro.json", "$dir/b/libro.json", "--salida=$dir/out"],
                dirname(__DIR__, 2),
                static function (string $texto): void {
                },
                static function (string $texto) use (&$errores): void {
                    $errores .= $texto;
                },
            );

            igual(3, $codigo);
            verdadero(str_contains($errores, "$dir/a/libro.json") && str_contains($errores, "$dir/b/libro.json"), 'el error no nombra los dos archivos');
            verdadero(!is_dir("$dir/out"), 'se escribió algo antes de detectar el repetido');
        });
    },

    'El CLI comprueba los ejemplos y no deja carpetas temporales' => function (): void {
        $antes = count(glob(sys_get_temp_dir() . '/portadas-svg-*') ?: []);
        $codigo = Cli::ejecutar(['--comprobar'], dirname(__DIR__, 2), static function (string $texto): void {
        }, static function (string $texto): void {
        });

        igual(0, $codigo);
        igual($antes, count(glob(sys_get_temp_dir() . '/portadas-svg-*') ?: []));
    },

    'El CLI genera una lista CSV, avisa de las letras sin cubrir y no escribe nada si hay errores' => function (): void {
        conCarpeta(function (string $dir): void {
            file_put_contents("$dir/buena.csv", "titulo,autor,paginas,tradicion\nLodz 道,Ana,100,griega\nDos,Beto,50,\n");
            file_put_contents("$dir/mala.csv", "titulo,autor,paginas,tradicion\nUno,Ana,100,griega\nDos,,50,\n");

            [$codigo, $salida, $errores] = correrCli(["--lista=$dir/buena.csv", "--salida=$dir/salida"]);
            igual(0, $codigo);
            igual(['ana-lodz', 'beto-dos'], array_map('basename', glob("$dir/salida/*") ?: []));
            verdadero(is_file("$dir/salida/ana-lodz/portada.svg"), 'falta la portada');
            verdadero(str_contains($errores, 'Aviso, ana-lodz: El título lleva letras que ni las fuentes ni las fuentes extra tienen (道'), $errores);

            // Una fila mala: ninguna carpeta se escribe, ni la de la fila buena.
            [$codigo, , $errores] = correrCli(["--lista=$dir/mala.csv", "--salida=$dir/otra"]);
            igual(3, $codigo);
            verdadero(str_contains($errores, 'fila 3'), $errores);
            verdadero(!is_dir("$dir/otra"), 'escribió algo con errores en la lista');

            // Un libro de la lista y otro de un JSON con el mismo nombre de carpeta se rechazan.
            file_put_contents("$dir/ana-lodz.json", '{"titulo":"X","autor":"Y","paginas":10}');
            [$codigo, , $errores] = correrCli(["--lista=$dir/buena.csv", "$dir/ana-lodz.json", "--salida=$dir/tercera"]);
            igual(3, $codigo);
            verdadero(str_contains($errores, "se llaman igual ('ana-lodz')"), $errores);
            verdadero(!is_dir("$dir/tercera"), 'escribió algo con un nombre repetido');

            [$codigo, , $errores] = correrCli(['--lista=']);
            igual(2, $codigo);
            [$codigo] = correrCli(['--comprobar', "--lista=$dir/buena.csv"]);
            igual(2, $codigo);
        });
    },

    'El CLI puede escribir solo lo que cambió, un manifiesto y un JSON, y da el código de salida que toca' => function (): void {
        conCarpeta(function (string $dir): void {
            file_put_contents("$dir/lista.csv", "titulo,autor,paginas\nUno,Ana,100\nDos,Beto,50\n");
            $opciones = ["--lista=$dir/lista.csv", "--salida=$dir/salida", '--incremental', '--manifiesto'];

            [$codigo, $texto] = correrCli($opciones);
            igual(0, $codigo);
            verdadero(str_contains($texto, '2 libros (2 escritos, 0 sin cambios)'), $texto);
            $manifiesto = json_decode(leer("$dir/salida/manifiesto.json"), true);
            verdadero(is_array($manifiesto) && $manifiesto['total'] === 2 && $manifiesto['escritos'] === 2, 'manifiesto.json');
            $primero = is_array($manifiesto) && is_array($manifiesto['libros'] ?? null) ? ($manifiesto['libros'][0] ?? null) : null;
            $tamanos = is_array($primero) && is_array($primero['archivos'] ?? null) ? $primero['archivos'] : [];
            verdadero(is_int($tamanos['portada.svg'] ?? null) && $tamanos['portada.svg'] > 1000, 'el manifiesto no trae los tamaños');

            // Segunda vez, sin tocar nada: no se escribe ningún libro.
            $hora = filemtime("$dir/salida/ana-uno/portada.svg");
            [, $texto] = correrCli($opciones);
            verdadero(str_contains($texto, '0 escritos, 2 sin cambios'), $texto);
            igual($hora, filemtime("$dir/salida/ana-uno/portada.svg"));

            // Cambia un libro: solo ese se vuelve a escribir. Y si falta una pieza, también.
            file_put_contents("$dir/lista.csv", "titulo,autor,paginas\nUno,Ana,120\nDos,Beto,50\n");
            [, $texto] = correrCli($opciones);
            verdadero(str_contains($texto, '1 escritos, 1 sin cambios'), $texto);
            unlink("$dir/salida/beto-dos/lomo.svg");
            [, $texto] = correrCli($opciones);
            verdadero(str_contains($texto, '1 escritos, 1 sin cambios') && is_file("$dir/salida/beto-dos/lomo.svg"), $texto);
            // Sin --incremental se escribe todo, y no deja marcas de «sin cambios».
            [, $texto] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/salida"]);
            verdadero(!str_contains($texto, ': sin cambios'), $texto);

            // --json imprime el manifiesto y nada más por la salida estándar.
            [$codigo, $json] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/otra", '--json']);
            igual(0, $codigo);
            $datos = json_decode($json, true);
            verdadero(is_array($datos) && $datos['total'] === 2 && !str_contains($json, 'otra/ana-uno:'), $json);

            // Códigos de salida: datos que no valen = 3, uso incorrecto = 2.
            file_put_contents("$dir/mala.csv", "titulo,autor,paginas\nUno,,100\n");
            [$codigo] = correrCli(["--lista=$dir/mala.csv", "--salida=$dir/x"]);
            igual(3, $codigo);
            [$codigo] = correrCli(['--incremental']);
            igual(2, $codigo);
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
            $svg = leer("$dir/salida/indice.svg");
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
            $libro = Rutas::ejemplos(dirname(__DIR__, 2)) . '/platon-apologia.json';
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
            [$codigo, , $errores] = correrCli(['ejemplos/entradas/platon-apologia.json', $opcion]);
            igual(2, $codigo);
            verdadero(str_contains($errores, "$opcion necesita su valor") && !str_contains($errores, 'desconocida'), "$opcion: dice que falta el valor");
        }
        [, , $errores] = correrCli(['--nada']);
        verdadero(str_contains($errores, 'Opción desconocida: --nada'), 'una opción que no existe sigue siendo desconocida');
    },
];
