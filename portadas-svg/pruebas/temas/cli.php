<?php

declare(strict_types=1);

use PortadasSvg\Cli\Cli;
use PortadasSvg\Libro\Libro;

/** Pruebas del CLI: uso, errores de argumentos y comprobación de los ejemplos. */

return [
    'Un JSON que es una lista o un valor suelto no se acepta como libro' => function (): void {
        foreach (['[1, 2, 3]', '"texto"', '42'] as $contenido) {
            $ruta = sys_get_temp_dir() . '/portadas-svg-lista-' . bin2hex(random_bytes(4)) . '.json';
            escribirArchivo($ruta, $contenido);
            try {
                Libro::desdeArchivo($ruta);
                throw new RuntimeException("se aceptó $contenido como libro");
            } catch (InvalidArgumentException $error) {
                contiene($error->getMessage(), 'debe ser un objeto', 'el mensaje no explica que debe ser un objeto: ' . $error->getMessage());
            } finally {
                unlink($ruta);
            }
        }
    },

    'El CLI explica el uso y rechaza lo que no entiende' => function (): void {
        [$codigo, $salida] = correrCli(['--help']);
        igual(0, $codigo);
        contiene($salida, 'Uso:', '--help no imprime el uso');

        [$codigo, , $errores] = correrCli(['--nada']);
        igual(2, $codigo);
        contiene($errores, '--nada', 'el error no nombra la opción desconocida');

        igual(2, correrCli(['--salida='])[0]);
        igual(2, correrCli([])[0]);
        igual(2, correrCli(['--comprobar', 'libro.json'])[0]);

        [$codigo, , $errores] = correrCli(['/no/existe.json']);
        igual(3, $codigo);
        contiene($errores, '/no/existe.json', 'el error no nombra el archivo');
        noContiene($errores, 'Failed to open', 'se coló un aviso de PHP');
    },

    'Dos libros con el mismo nombre de archivo se rechazan sin escribir nada' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirArchivo("$dir/a/libro.json", '{"titulo":"A","autor":"X","paginas":100}');
            escribirArchivo("$dir/b/libro.json", '{"titulo":"B","autor":"Y","paginas":100}');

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
        // En otro proceso y con su propia carpeta temporal: contar en /tmp fallaba si otra corrida escribía a la vez.
        conCarpeta(function (string $dir): void {
            $orden = [PHP_BINARY, '-d', "sys_temp_dir=$dir", dirname(__DIR__, 2) . '/bin/generar.php', '--comprobar'];
            $proceso = proc_open($orden, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubos);
            if (!is_resource($proceso)) {
                throw new RuntimeException('no se pudo lanzar el CLI');
            }
            stream_get_contents($tubos[1]);
            stream_get_contents($tubos[2]);

            igual(0, proc_close($proceso));
            igual([], glob("$dir/*") ?: []);
        });
    },

    'Una opción con valor escrita sin su «=» dice qué le falta, no que no existe' => function (): void {
        foreach (['--salida', '--lista', '--extra', '--interruptores'] as $opcion) {
            [$codigo, , $errores] = correrCli(['ejemplos/entradas/platon-apologia.json', $opcion]);
            igual(2, $codigo);
            verdadero(str_contains($errores, "$opcion necesita su valor") && !str_contains($errores, 'desconocida'), "$opcion: dice que falta el valor");
        }
        [, , $errores] = correrCli(['--nada']);
        contiene($errores, 'Opción desconocida: --nada', 'una opción que no existe sigue siendo desconocida');
    },
];
