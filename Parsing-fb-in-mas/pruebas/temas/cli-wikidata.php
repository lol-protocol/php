<?php

declare(strict_types=1);

/** bin/wikidata.php. */
return [
    'un volcado cortado (sin su «]» final) se avisa y sale con 1' => static function (): void {
        $carpeta = carpetaTemporal();
        $completo = (string) file_get_contents(MUESTRAS . '/wikidata-muestra.json');
        $cortado = $carpeta . '/cortado.json';
        file_put_contents($cortado, substr($completo, 0, (int) strrpos($completo, "\n]")));
        [$codigo, , $errores] = correr('wikidata', [$cortado]);
        igual('wikidata.php: volcado cortado sale con 1', 1, $codigo);
        igual('wikidata.php: volcado cortado lo dice', true, str_contains(implode("\n", $errores), 'está cortado'));
        [$codigo] = correr('wikidata', [$cortado, '--max=1']);
        igual('wikidata.php: con --max se para antes del final y no es un corte', 0, $codigo);
        [$codigo] = correr('wikidata', [MUESTRAS . '/wikidata-muestra.json']);
        igual('wikidata.php: un volcado completo sale con 0', 0, $codigo);
    },

    'filtra por país y no descarga' => static function (): void {
        [$codigo, $salida] = correr('wikidata', [MUESTRAS . '/wikidata-muestra.json', '--pais=Q298']);
        igual('wikidata.php: una persona chilena', [0, 1], [$codigo, count($salida)]);
        [$codigo] = correr('wikidata', ['https://dumps.wikimedia.org/x.json']);
        igual('wikidata.php: rechaza una URL', 2, $codigo);
    },

    'respeta la lista de exclusión' => static function (): void {
        $tmp = carpetaTemporal();
        file_put_contents("$tmp/excluir-wd.txt", "wikidata:Q1\n");
        [$codigo, $salida] = correr('wikidata', [MUESTRAS . '/wikidata-muestra.json', "--excluir=$tmp/excluir-wd.txt"]);
        igual('wikidata.php --excluir: sale Q4 y no Q1', [0, 1, true], [$codigo, count($salida), str_contains($salida[0] ?? '', '"usuario":"Q4"')]);
    },
];
