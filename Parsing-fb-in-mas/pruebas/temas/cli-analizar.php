<?php

declare(strict_types=1);

/** bin/analizar.php. */
return [
    'no descarga de la red' => static function (): void {
        [$codigo, , $errores] = correr('analizar', ['https://www.facebook.com/alguien']);
        igual('CLI: rechaza una URL con código 2, como los demás programas', 2, $codigo);
        igual('CLI: explica que no descarga', true, str_contains(implode("\n", $errores), 'no descarga'));
        [$codigo] = correr('analizar', ['--capturado=2026-11-04', MUESTRAS . '/twitter.html']);
        igual('CLI: archivo bueno sale con 0', 0, $codigo);
    },

    'carpetas: una buena (con una página repetida) sale con 0; con una página ilegible, con 1' => static function (): void {
        $tmp = carpetaTemporal();
        mkdir("$tmp/buenas");
        copy(MUESTRAS . '/facebook.html', "$tmp/buenas/uno.html");
        copy(MUESTRAS . '/facebook.html', "$tmp/buenas/copia-del-uno.html");
        copy(MUESTRAS . '/twitter.html', "$tmp/buenas/dos.html");
        [$codigo, $salida] = correr('analizar', ['--jsonl', "$tmp/buenas"]);
        igual('analizar.php: carpeta buena sale con 0', 0, $codigo);
        igual('analizar.php: la misma URL sale una vez (2 de 3 páginas)', 2, count($salida));
        mkdir("$tmp/mala");
        copy(MUESTRAS . '/desconocida.html', "$tmp/mala/rara.html");
        [$codigo, $salida] = correr('analizar', ['--jsonl', "$tmp/mala"]);
        igual('analizar.php: una página que no se reconoce sale con 1', [1, 0], [$codigo, count($salida)]);
    },

    'una carpeta sin .html es casi siempre una ruta equivocada: avisa y sale con 1, no en silencio con 0' => static function (): void {
        $tmp = carpetaTemporal();
        mkdir("$tmp/vacia");
        file_put_contents("$tmp/vacia/notas.txt", 'no es una página');
        [$codigo, , $errores] = correr('analizar', ['--jsonl', "$tmp/vacia"]);
        igual('analizar.php: una carpeta sin páginas avisa y sale con 1', [1, true], [$codigo, str_contains(implode("\n", $errores), 'la carpeta no tiene archivos .html')]);
    },

    'la misma página en dos formas de la URL sale una vez' => static function (): void {
        $tmp = carpetaTemporal();
        $variantes = ['https://www.facebook.com/ana.ejemplo/', 'https://m.facebook.com/ana.ejemplo?ref=bookmarks#about'];
        mkdir("$tmp/variantes");
        foreach ($variantes as $n => $urlVariante) {
            file_put_contents("$tmp/variantes/p$n.html", '<link rel="canonical" href="' . $urlVariante . '"><meta property="og:title" content="Ana Ejemplo">');
        }
        [$codigo, $salida] = correr('analizar', ['--jsonl', "$tmp/variantes"]);
        igual('analizar.php: la misma página con dos formas de URL sale una vez', [0, 1], [$codigo, count($salida)]);
    },

    'respeta la lista de exclusión' => static function (): void {
        $tmp = carpetaTemporal();
        file_put_contents("$tmp/excluir.txt", "# retirada\nhttps://www.facebook.com/ana.ejemplo\n");
        [$codigo, $salida] = correr('analizar', ['--jsonl', "--excluir=$tmp/excluir.txt", MUESTRAS . '/facebook.html', MUESTRAS . '/twitter.html']);
        igual('analizar.php --excluir: sale solo la que no está en la lista', [0, 1], [$codigo, count($salida)]);
        igual('analizar.php --excluir: y es la de Twitter', true, str_contains($salida[0] ?? '', '"red":"twitter"'));
        file_put_contents("$tmp/mala.txt", "no es una entrada\n");
        [$codigo, $salida] = correr('analizar', ["--excluir=$tmp/mala.txt", MUESTRAS . '/twitter.html']);
        igual('analizar.php --excluir: una lista mala sale con 2 y no escribe perfiles', [2, false], [$codigo, str_contains(implode('', $salida), '"red"')]);
    },

    '--sin-revision' => static function (): void {
        [$codigo, $salida] = correr('analizar', ['--sin-revision', '--jsonl', MUESTRAS . '/facebook.html']);
        igual('analizar.php --sin-revision: sale sin marcas', [0, true], [$codigo, str_contains($salida[0] ?? '', '"marcas":[]')]);
    },

    'una lista sin entradas avisa y no falla' => static function (): void {
        $tmp = carpetaTemporal();
        file_put_contents("$tmp/vacia.txt", "# nadie por ahora\n\n");
        [$codigo, , $errores] = correr('analizar', ['--jsonl', "--excluir=$tmp/vacia.txt", MUESTRAS . '/twitter.html']);
        igual('analizar.php: una lista de exclusión sin entradas avisa y no falla', [0, true], [$codigo, str_contains(implode("\n", $errores), 'no tiene ninguna entrada')]);
    },

    'respuestas de la API de WikiTree' => static function (): void {
        $tmp = carpetaTemporal();
        [$codigo, $salida] = correr('analizar', ['--jsonl', MUESTRAS . '/wikitree-api.json']);
        igual('analizar.php: un .json de WikiTree suelta sus tres perfiles', [0, 3], [$codigo, count($salida)]);
        file_put_contents("$tmp/excluir-wt.txt", "wikitree:Vivo-7\n");
        [$codigo, $salida] = correr('analizar', ['--jsonl', "--excluir=$tmp/excluir-wt.txt", MUESTRAS . '/wikitree-api.json']);
        igual('analizar.php: la lista de exclusión también vale para la API de WikiTree', [0, 2, false], [$codigo, count($salida), str_contains(implode('', $salida), 'Vivo-7')]);
        file_put_contents("$tmp/roto.json", 'no es json');
        [$codigo] = correr('analizar', ["$tmp/roto.json"]);
        igual('analizar.php: un .json roto sale con 1', 1, $codigo);
    },

    'sin --jsonl da un solo arreglo JSON' => static function (): void {
        [$codigo, $salida] = correr('analizar', [MUESTRAS . '/twitter.html', MUESTRAS . '/facebook.html']);
        $arreglo = json_decode(implode("\n", $salida), true);
        igual('analizar.php sin --jsonl: un solo arreglo JSON con las dos páginas', [0, true, 2], [$codigo, is_array($arreglo) && array_is_list($arreglo), is_array($arreglo) ? count($arreglo) : -1]);
    },
];
