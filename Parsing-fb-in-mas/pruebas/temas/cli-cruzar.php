<?php

declare(strict_types=1);

/** bin/cruzar.php. */
return [
    'una línea de candidato' => static function (): void {
        $tmp = carpetaTemporal();
        escribirPareja($tmp);
        [$codigo, $salida] = correr('cruzar', ["$tmp/a.jsonl", "$tmp/b.jsonl"]);
        igual('cruzar.php: sale con 0 y una línea de candidato', [0, 1], [$codigo, count($salida)]);
    },

    'archivos que empiezan con la marca BOM' => static function (): void {
        $tmp = carpetaTemporal();
        escribirPareja($tmp);
        foreach (['a', 'b'] as $archivo) {
            file_put_contents("$tmp/$archivo.jsonl", "\xEF\xBB\xBF" . file_get_contents("$tmp/$archivo.jsonl"));
        }
        [$codigo, $salida] = correr('cruzar', ["$tmp/a.jsonl", "$tmp/b.jsonl"]);
        igual('cruzar.php: con BOM encuentra el mismo candidato', [0, 1], [$codigo, count($salida)]);
    },

    'respeta la lista de exclusión' => static function (): void {
        $tmp = carpetaTemporal();
        escribirPareja($tmp);
        file_put_contents("$tmp/excluir-cruce.txt", "wikitree:Gonzalez-1234\n");
        [$codigo, $salida] = correr('cruzar', ["$tmp/a.jsonl", "$tmp/b.jsonl", "--excluir=$tmp/excluir-cruce.txt"]);
        igual('cruzar.php --excluir: la persona excluida no genera candidatos', [0, 0], [$codigo, count($salida)]);
    },

    'opciones fuera de rango, archivo que no existe y --anios=0' => static function (): void {
        $tmp = carpetaTemporal();
        escribirPareja($tmp);
        foreach ([['--umbral=0', 'umbral cero'], ['--umbral=2', 'umbral mayor que 1'], ['--anios=-3', 'años negativos'], ['--palabras=0', 'cero palabras']] as [$bandera, $que]) {
            [$codigo, , $errores] = correr('cruzar', ["$tmp/a.jsonl", "$tmp/b.jsonl", $bandera]);
            igual("cruzar.php: $que sale con 2 y lo explica", [2, true], [$codigo, $errores !== []]);
        }
        [$codigo] = correr('cruzar', ["$tmp/a.jsonl", "$tmp/no-existe.jsonl"]);
        igual('cruzar.php: un archivo que no existe sale con 1', 1, $codigo);
        [$codigo, $salida] = correr('cruzar', ["$tmp/a.jsonl", "$tmp/b.jsonl", '--anios=0']);
        igual('cruzar.php --anios=0: la pareja de 1850 y 1851 deja de ser candidata', [0, 0], [$codigo, count($salida)]);
    },

    'líneas que no son un objeto JSON' => static function (): void {
        $tmp = carpetaTemporal();
        escribirPareja($tmp);
        file_put_contents("$tmp/con-ilegibles.jsonl", "esto no es json\n" . (string) file_get_contents("$tmp/a.jsonl") . "[1,2,3]\n");
        [$codigo, , $errores] = correr('cruzar', ["$tmp/con-ilegibles.jsonl", "$tmp/b.jsonl"]);
        igual('cruzar.php: cuenta y avisa las líneas que no son un objeto JSON (2), como purgar.php', true, str_contains(implode("\n", $errores), '2 líneas que no son un objeto JSON'));
        file_put_contents("$tmp/con-vacios.jsonl", "{}\n" . (string) file_get_contents("$tmp/a.jsonl"));
        [$codigo, , $errores] = correr('cruzar', ["$tmp/con-vacios.jsonl", "$tmp/b.jsonl"]);
        igual('cruzar.php: un «{}» no se cuenta como línea que no es un objeto JSON', false, str_contains(implode("\n", $errores), 'no son un objeto JSON') || str_contains(implode("\n", $errores), 'no es un objeto JSON'));
    },
];
