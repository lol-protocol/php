<?php

declare(strict_types=1);

use ParsingFbInMas\Lote;

/** Los seis programas hablan igual y rechazan lo que no entienden, en vez de tratarlo como un archivo. */
return [
    'purgar.php y cruzar.php: una lista sin entradas avisa' => static function (): void {
        $tmp = carpetaTemporal();
        escribirPareja($tmp);
        escribirGenerado($tmp);
        file_put_contents("$tmp/vacia.txt", "# nadie por ahora\n\n");
        foreach (['purgar' => ["$tmp/generado.jsonl"], 'cruzar' => ["$tmp/a.jsonl", "$tmp/b.jsonl"]] as $programa => $entradas) {
            [, , $errores] = correr($programa, [...$entradas, "--excluir=$tmp/vacia.txt"]);
            igual("$programa.php: la lista sin entradas avisa", true, str_contains(implode("\n", $errores), 'no tiene ninguna entrada'));
        }
    },

    'opciones desconocidas, --help y valores mal escritos' => static function (): void {
        $tmp = carpetaTemporal();
        escribirPareja($tmp);
        escribirGenerado($tmp);
        file_put_contents("$tmp/wd.jsonl", json_encode(fichaDeWikidata(), Lote::JSON) . "\n");
        $programas = [
            'analizar' => [MUESTRAS . '/twitter.html'],
            'cruzar' => ["$tmp/a.jsonl", "$tmp/b.jsonl"],
            'purgar' => ["$tmp/generado.jsonl"],
            'wikidata' => [MUESTRAS . '/wikidata-muestra.json'],
            'wikidata-nombres' => [MUESTRAS . '/wikidata-nombres-muestra.json', "$tmp/wd.jsonl"],
            'diagnostico' => [MUESTRAS . '/twitter.html'],
        ];
        foreach ($programas as $programa => $entradas) {
            [$codigo, $stdout, $stderr] = ejecutar($programa, [...$entradas, '--opcion-que-no-existe']);
            igual("$programa.php: una opción desconocida sale con 2, lo dice y no escribe nada", [2, true, ''], [$codigo, str_contains($stderr, 'Opción desconocida «--opcion-que-no-existe»'), $stdout]);
            [$codigo, $stdout] = ejecutar($programa, ['--help']);
            igual("$programa.php --help escribe el uso y sale con 0", [0, true], [$codigo, str_starts_with($stdout, 'Uso: php bin/' . $programa . '.php')]);
        }
        foreach (['analizar', 'cruzar', 'purgar', 'wikidata', 'wikidata-nombres'] as $programa) {
            [$codigo, $stdout, $stderr] = ejecutar($programa, ['--excluir', "$tmp/purga.txt", ...$programas[$programa]]);
            igual("$programa.php: --excluir con espacio (en vez de =) sale con 2 y no escribe nada: la exclusión no se pierde en silencio", [2, true, ''], [$codigo, str_contains($stderr, '--excluir pide un valor y se escribe junto'), $stdout]);
        }
        foreach ([
            ['wikidata', ['--max=abc'], '--max pide un número entero'],
            ['wikidata', ['--max=0'], '--max pide un número entero'],
            ['wikidata', ['--capturado=ayer'], '--capturado pide una fecha real'],
            ['wikidata', ['--capturado=2026-02-30'], '--capturado pide una fecha real'],
            // Un salto de línea al final (un valor leído de un archivo): antes pasaba por bueno.
            ['wikidata', ["--capturado=2026-11-20\n"], '--capturado pide una fecha real'],
            ['wikidata', ["--max=1\n"], '--max pide un número entero'],
            ['wikidata', ["--pais=Q298\n"], '--pais pide un identificador de Wikidata'],
            ['analizar', ['--capturado=2026-13-01'], '--capturado pide una fecha real'],
            ['cruzar', ['--anios=abc'], '--anios pide un número entero'],
            ['cruzar', ['--palabras=0'], '--palabras pide un número entero'],
            ['cruzar', ['--umbral=x'], '--umbral pide un número'],
        ] as [$programa, $extra, $mensaje]) {
            [$codigo, $stdout, $stderr] = ejecutar($programa, [...$programas[$programa], ...$extra]);
            igual("$programa.php {$extra[0]}: sale con 2 con «{$mensaje}» y no escribe nada", [2, true, ''], [$codigo, str_contains($stderr, $mensaje), $stdout]);
        }
        [$codigo, $stdout] = ejecutar('wikidata', [...$programas['wikidata'], '--max=1', '--capturado=2026-11-20']);
        igual('wikidata.php: --max=1 y una fecha real sí funcionan (1 persona, con su fecha de captura)', [0, 1, true], [$codigo, substr_count($stdout, "\n"), str_contains($stdout, '"capturado":"2026-11-20"')]);
        [$codigo, $stdout, $stderr] = ejecutar('cruzar', ['https://example.org/a.jsonl', "$tmp/b.jsonl"]);
        igual('cruzar.php: una URL en vez de un archivo sale con 2 y lo explica, como los demás', [2, true, ''], [$codigo, str_contains($stderr, 'esto no descarga nada'), $stdout]);
        foreach (['analizar' => 'https://x.com/ana', 'diagnostico' => 'https://x.com/ana', 'purgar' => 'https://x.com/a.jsonl', 'wikidata' => 'https://dumps.example.org/x.json'] as $programa => $url) {
            [$codigo, $stdout, $stderr] = ejecutar($programa, [$url, ...($programa === 'purgar' ? ["--excluir=$tmp/purga.txt"] : [])]);
            igual("$programa.php: una URL en vez de un archivo sale con 2, lo explica y no escribe nada", [2, true, ''], [$codigo, str_contains($stderr, 'esto no descarga nada'), $stdout]);
        }
        [$codigo, $stdout] = ejecutar('cruzar', [...$programas['cruzar'], '--anios=0', '--palabras=1', '--umbral=0.5']);
        igual('cruzar.php: valores válidos de --anios, --palabras y --umbral se aceptan', 0, $codigo);
    },
];
