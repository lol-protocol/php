<?php

declare(strict_types=1);

/** bin/wikidata.php. */
return [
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
