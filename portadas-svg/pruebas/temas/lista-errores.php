<?php

declare(strict_types=1);

use PortadasSvg\Libro\Libro;
use PortadasSvg\Libro\Lista;

/** Pruebas de los errores de la lista CSV: todos juntos, con número de fila, y --omitir-errores. */

return [
    'La lista da todos los errores juntos, con el número de fila' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirArchivo("$dir/lista.csv", implode("\n", [
                'titulo,autor,paginas,tradicion,categoria,id',
                'Bien,Ana,100,griega,poesia,',            // fila 2: bien
                'Sin autor,,100,,,',                      // fila 3
                'Mala tradición,Ana,100,marciana,,',      // fila 4
                'Páginas raras,Ana,cien,,,',              // fila 5
                'Mala categoría,Ana,100,,fantasia,',      // fila 6
                'Id con mayúscula,Ana,100,,,Mi Libro',    // fila 7
                'Bien,Ana,100,,,',                        // fila 8: mismo nombre que la fila 2
                'Demasiadas,Ana,100,,,,sobra',            // fila 9
            ]) . "\n");
            try {
                Lista::leer("$dir/lista.csv");
                throw new RuntimeException('no lanzó');
            } catch (InvalidArgumentException $error) {
                $mensaje = $error->getMessage();
                contiene($mensaje, '7 filas con errores', $mensaje);
                foreach ([
                    "fila 3 («Sin autor»): 'titulo' y 'autor' son obligatorios",
                    "fila 4 («Mala tradición»): 'tradicion': la tradición «marciana» no existe",
                    "fila 5 («Páginas raras»): 'paginas' debe ser un número entero, no «cien»",
                    "fila 6 («Mala categoría»): 'categoria': la categoría «fantasia» no existe",
                    "fila 7 («Id con mayúscula»): 'id' debe llevar solo letras minúsculas",
                    "fila 8 («Bien»): el id 'ana-bien' ya lo usa la fila 2",
                    "fila 9 («Demasiadas»): tiene más celdas que columnas",
                ] as $esperado) {
                    contiene($mensaje, $esperado, "falta «{$esperado}» en:\n$mensaje");
                }
                noContiene($mensaje, 'fila 2 (', 'la fila buena no debe salir como error');
            }
        });
    },

    'Con --omitir-errores la lista salta las filas malas y avisa de cada una' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirArchivo("$dir/lista.csv", "titulo,autor,paginas,tradicion\nBuena,Ana,100,griega\nMala,Beto,100,marciana\nOtra buena,Cleo,50,\nSin autor,,50,\n");

            $avisos = [];
            $libros = Lista::leer("$dir/lista.csv", true, static function (string $aviso) use (&$avisos): void {
                $avisos[] = $aviso;
            });
            igual(['ana-buena', 'cleo-otra-buena'], array_map(static fn (Libro $libro): string => $libro->id, $libros));
            igual(2, count($avisos));
            $todos = implode("\n", $avisos);
            verdadero(str_contains($todos, 'se omite la fila 3 («Mala»)') && str_contains($todos, 'se omite la fila 5 («Sin autor»)'), $todos);
            lanza(InvalidArgumentException::class, fn () => Lista::leer("$dir/lista.csv"));

            [$codigo, $salida, $errores] = correrCli(["--lista=$dir/lista.csv", '--omitir-errores', "--salida=$dir/salida"]);
            igual(0, $codigo);
            igual(['ana-buena', 'cleo-otra-buena'], array_map('basename', glob("$dir/salida/*") ?: []));
            verdadero(substr_count($errores, 'Aviso: ') === 2, $errores);
            [$codigo] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/otra"]);
            igual(3, $codigo);
            verdadero(!is_dir("$dir/otra"), 'escribió algo sin --omitir-errores');
        });
    },
];
