<?php

declare(strict_types=1);


/** Pruebas del CLI con listas CSV: avisos, escritura incremental, manifiesto y JSON. */

return [
    'El CLI genera una lista CSV, avisa de las letras sin cubrir y no escribe nada si hay errores' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirArchivo("$dir/buena.csv", "titulo,autor,paginas,tradicion\nLodz ა,Ana,100,griega\nDos,Beto,50,\n");
            escribirArchivo("$dir/mala.csv", "titulo,autor,paginas,tradicion\nUno,Ana,100,griega\nDos,,50,\n");

            [$codigo, $salida, $errores] = correrCli(["--lista=$dir/buena.csv", "--salida=$dir/salida"]);
            igual(0, $codigo);
            igual(['ana-lodz', 'beto-dos'], array_map('basename', glob("$dir/salida/*") ?: []));
            verdadero(is_file("$dir/salida/ana-lodz/portada.svg"), 'falta la portada');
            contiene($errores, 'Aviso, ana-lodz: El título lleva letras que ni las fuentes ni las fuentes extra tienen (ა', $errores);

            // Una fila mala: ninguna carpeta se escribe, ni la de la fila buena.
            [$codigo, , $errores] = correrCli(["--lista=$dir/mala.csv", "--salida=$dir/otra"]);
            igual(3, $codigo);
            contiene($errores, 'fila 3', $errores);
            verdadero(!is_dir("$dir/otra"), 'escribió algo con errores en la lista');

            // Un libro de la lista y otro de un JSON con el mismo nombre de carpeta se rechazan.
            escribirArchivo("$dir/ana-lodz.json", '{"titulo":"X","autor":"Y","paginas":10}');
            [$codigo, , $errores] = correrCli(["--lista=$dir/buena.csv", "$dir/ana-lodz.json", "--salida=$dir/tercera"]);
            igual(3, $codigo);
            contiene($errores, "se llaman igual ('ana-lodz')", $errores);
            verdadero(!is_dir("$dir/tercera"), 'escribió algo con un nombre repetido');

            [$codigo, , $errores] = correrCli(['--lista=']);
            igual(2, $codigo);
            [$codigo] = correrCli(['--comprobar', "--lista=$dir/buena.csv"]);
            igual(2, $codigo);
        });
    },

    'El CLI puede escribir solo lo que cambió, un manifiesto y un JSON, y da el código de salida que toca' => function (): void {
        conCarpeta(function (string $dir): void {
            escribirArchivo("$dir/lista.csv", "titulo,autor,paginas\nUno,Ana,100\nDos,Beto,50\n");
            $opciones = ["--lista=$dir/lista.csv", "--salida=$dir/salida", '--incremental', '--manifiesto'];

            [$codigo, $texto] = correrCli($opciones);
            igual(0, $codigo);
            contiene($texto, '2 libros (2 escritos, 0 sin cambios)', $texto);
            $manifiesto = json_decode(leer("$dir/salida/manifiesto.json"), true);
            verdadero(is_array($manifiesto) && $manifiesto['total'] === 2 && $manifiesto['escritos'] === 2, 'manifiesto.json');
            $primero = is_array($manifiesto) && is_array($manifiesto['libros'] ?? null) ? ($manifiesto['libros'][0] ?? null) : null;
            $tamanos = is_array($primero) && is_array($primero['archivos'] ?? null) ? $primero['archivos'] : [];
            verdadero(is_int($tamanos['portada.svg'] ?? null) && $tamanos['portada.svg'] > 1000, 'el manifiesto no trae los tamaños');

            // Segunda vez, sin tocar nada: no se escribe ningún libro.
            $hora = filemtime("$dir/salida/ana-uno/portada.svg");
            [, $texto] = correrCli($opciones);
            contiene($texto, '0 escritos, 2 sin cambios', $texto);
            igual($hora, filemtime("$dir/salida/ana-uno/portada.svg"));

            // Cambia un libro: solo ese se vuelve a escribir. Y si falta una pieza, también.
            escribirArchivo("$dir/lista.csv", "titulo,autor,paginas\nUno,Ana,120\nDos,Beto,50\n");
            [, $texto] = correrCli($opciones);
            contiene($texto, '1 escritos, 1 sin cambios', $texto);
            unlink("$dir/salida/beto-dos/lomo.svg");
            [, $texto] = correrCli($opciones);
            verdadero(str_contains($texto, '1 escritos, 1 sin cambios') && is_file("$dir/salida/beto-dos/lomo.svg"), $texto);
            // Sin --incremental se escribe todo, y no deja marcas de «sin cambios».
            [, $texto] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/salida"]);
            noContiene($texto, ': sin cambios', $texto);

            // --json imprime el manifiesto y nada más por la salida estándar.
            [$codigo, $json] = correrCli(["--lista=$dir/lista.csv", "--salida=$dir/otra", '--json']);
            igual(0, $codigo);
            $datos = json_decode($json, true);
            verdadero(is_array($datos) && $datos['total'] === 2 && !str_contains($json, 'otra/ana-uno:'), $json);

            // Códigos de salida: datos que no valen = 3, uso incorrecto = 2.
            escribirArchivo("$dir/mala.csv", "titulo,autor,paginas\nUno,,100\n");
            [$codigo] = correrCli(["--lista=$dir/mala.csv", "--salida=$dir/x"]);
            igual(3, $codigo);
            [$codigo] = correrCli(['--incremental']);
            igual(2, $codigo);
        });
    },
];
