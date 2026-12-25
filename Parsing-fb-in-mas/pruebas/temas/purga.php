<?php

declare(strict_types=1);

use ParsingFbInMas\Exclusiones;
use ParsingFbInMas\Json;
use ParsingFbInMas\Lote;
use ParsingFbInMas\Purga;

/** Purga de lo ya generado, y el programa que la hace. */
return [
    'una línea' => static function (): void {
        $excluirPurga = Exclusiones::desdeTexto("twitter:danaejemplo\nwikidata:Q2\n");
        $quitar = Purga::linea((string) json_encode(['red' => 'twitter', 'usuario' => 'DanaEjemplo', 'url' => 'https://x.com/danaejemplo'], Lote::JSON), $excluirPurga);
        igual('purga: la persona de la lista se quita', [null, false], [$quitar['linea'], $quitar['ilegible']]);
        $otra = '{"red":"twitter","usuario":"otra","url":"https://x.com/otra"}';
        igual('purga: otra persona se conserva tal cual, byte a byte', [$otra, 0], [Purga::linea($otra, $excluirPurga)['linea'], Purga::linea($otra, $excluirPurga)['parientes']]);
        $conParientes = '{"red":"wikidata","usuario":"Q1","url":"https://www.wikidata.org/wiki/Q1","parientes":[{"relacion":"padre","nombre":null,"id":"Q2"},{"relacion":"madre","nombre":null,"id":"Q8"}]}';
        $rp = Purga::linea($conParientes, $excluirPurga);
        $parientesQueQuedan = Json::en(json_decode((string) $rp['linea'], true), 'parientes');
        igual('purga: de un perfil que se queda se quita el pariente excluido', [1, ['Q8']], [$rp['parientes'], array_column(is_array($parientesQueQuedan) ? $parientesQueQuedan : [], 'id')]);
        igual('purga: una línea que no es JSON se conserva y se marca ilegible', [true, 'esto no es json'], [Purga::linea('esto no es json', $excluirPurga)['ilegible'], Purga::linea('esto no es json', $excluirPurga)['linea']]);
        igual('purga: un arreglo JSON tampoco es un perfil', true, Purga::linea('[1,2,3]', $excluirPurga)['ilegible']);
        // Un objeto vacío {} no es una línea ilegible
        igual('purga: «{}» no es ilegible y se conserva tal cual', [false, '{}'], [Purga::linea('{}', $excluirPurga)['ilegible'], Purga::linea('{}', $excluirPurga)['linea']]);
        igual('purga: un arreglo con datos sigue siendo ilegible', true, Purga::linea('[1]', $excluirPurga)['ilegible']);
    },

    'Lote::lineas y Purga::flujo' => static function (): void {
        igual('Lote::lineas: sin saltos de línea ni líneas vacías', ['uno', 'dos', 'tres'], iterator_to_array(Lote::lineas(memoria("uno\r\n\r\ndos\n\ntres")), false));

        $excluidos = Exclusiones::desdeTexto("twitter:dana\n");
        $otra = '{"red":"twitter","usuario":"otra","url":"https://x.com/otra"}';
        $salida = memoria();
        $cuenta = Purga::flujo(memoria('{"red":"twitter","usuario":"dana","url":"https://x.com/dana"}' . "\n$otra\nno es json\n"), $salida, $excluidos);
        rewind($salida);
        igual('Purga::flujo: cuenta lo leído, lo quitado y lo ilegible', ['leidas' => 3, 'quitadas' => 1, 'parientes' => 0, 'ilegibles' => 1], $cuenta);
        igual('Purga::flujo: escribe lo que queda, una línea cada uno', [$otra, 'no es json'], iterator_to_array(Lote::lineas($salida), false));

        $lleno = is_writable('/dev/full') ? fopen('/dev/full', 'wb') : false;
        if ($lleno !== false) {
            try {
                Purga::flujo(memoria("$otra\n"), $lleno, $excluidos);
                igual('Purga::flujo: si no se puede escribir, lanza', true, false);
            } catch (RuntimeException) {
                igual('Purga::flujo: si no se puede escribir, lanza', true, true);
            }
        }
    },

    'purgar.php --en-sitio conserva los permisos del archivo' => static function (): void {
        $tmp = carpetaTemporal();
        file_put_contents("$tmp/p.jsonl", '{"red":"twitter","usuario":"dana","url":"https://x.com/dana"}' . "\n" . '{"red":"twitter","usuario":"otra","url":"https://x.com/otra"}' . "\n");
        file_put_contents("$tmp/l.txt", "twitter:dana\n");
        chmod("$tmp/p.jsonl", 0640);
        [$codigo] = correr('purgar', ["$tmp/p.jsonl", "--excluir=$tmp/l.txt", '--en-sitio']);
        clearstatcache();
        igual('purgar.php --en-sitio: sale con 0, quita a la persona y deja los permisos', [0, 1, 0640], [$codigo, count(file("$tmp/p.jsonl") ?: []), fileperms("$tmp/p.jsonl") & 0777]);
    },

    'un JSONL que empieza con la marca BOM' => static function (): void {
        $excluidos = Exclusiones::desdeTexto("twitter:danaejemplo\n");
        $dana = "\xEF\xBB\xBF" . '{"red":"twitter","usuario":"danaejemplo","url":"https://x.com/danaejemplo"}';
        igual('purga: la persona excluida se quita aunque su línea empiece con la marca BOM', [null, false], [Purga::linea($dana, $excluidos)['linea'], Purga::linea($dana, $excluidos)['ilegible']]);
        igual('Json::objeto: la marca BOM no hace ilegible la línea', ['red' => 'x'], Json::objeto("\xEF\xBB\xBF" . '{"red":"x"}'));
        igual('Json::objeto: la marca en medio de la línea sigue siendo un error', null, Json::objeto('{"red":' . "\xEF\xBB\xBF" . '"x"}'));

        $tmp = carpetaTemporal();
        file_put_contents("$tmp/bom.jsonl", $dana . "\r\n" . '{"red":"twitter","usuario":"otra","url":"https://x.com/otra"}' . "\r\n");
        file_put_contents("$tmp/excluir.txt", "twitter:danaejemplo\n");
        [$codigo, $salida] = correr('purgar', ["$tmp/bom.jsonl", "--excluir=$tmp/excluir.txt"]);
        igual('purgar.php: con BOM quita a la primera persona y sale con 0', [0, 1, false], [$codigo, count($salida), str_contains(implode("\n", $salida), 'danaejemplo')]);
    },

    'purgar.php' => static function (): void {
        $tmp = carpetaTemporal();
        escribirGenerado($tmp);
        [$codigo, $salida] = correr('purgar', ["$tmp/generado.jsonl", "--excluir=$tmp/purga.txt"]);
        igual('purgar.php: a la salida estándar quita a una persona y no toca el archivo', [0, 2, 3], [$codigo, count($salida), count(file("$tmp/generado.jsonl") ?: [])]);
        [$codigo] = correr('purgar', ["$tmp/generado.jsonl", "--excluir=$tmp/purga.txt", '--en-sitio']);
        igual('purgar.php --en-sitio reescribe el archivo sin la persona y sin dejar temporales', [0, 2, []], [$codigo, count(file("$tmp/generado.jsonl") ?: []), glob("$tmp/*.tmp") ?: []]);
        file_put_contents("$tmp/con-basura.jsonl", "no es json\n" . '{"red":"twitter","usuario":"otra","url":"https://x.com/otra"}' . "\n");
        [$codigo, $salida] = correr('purgar', ["$tmp/con-basura.jsonl", "--excluir=$tmp/purga.txt"]);
        igual('purgar.php: una línea ilegible se conserva y el programa sale con 1', [1, 2], [$codigo, count($salida)]);
        [$codigo] = correr('purgar', ["$tmp/generado.jsonl"]);
        igual('purgar.php: sin --excluir sale con 2', 2, $codigo);
    },
];
