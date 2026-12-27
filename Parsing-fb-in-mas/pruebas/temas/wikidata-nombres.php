<?php

declare(strict_types=1);

use ParsingFbInMas\Exclusiones;
use ParsingFbInMas\Json;
use ParsingFbInMas\Lote;
use ParsingFbInMas\Wikidata;

/** Nombres de lugares y parientes de Wikidata, y el programa que los pone. */
return [
    'lugares y parientes' => static function (): void {
        $base = fichaDeWikidata();
        $volcadoNombres = MUESTRAS . '/wikidata-nombres-muestra.json';
        $n = Wikidata::resolverNombres($volcadoNombres, [$base]);
        $pn = $n['perfiles'][0];
        /** @param array<mixed> $a */
        $clave = static fn (array $a, string $k): mixed => array_key_exists($k, $a) ? $a[$k] : 'sin clave';
        igual('nombres: el lugar sale en español', 'Santiago de Chile', $clave($pn, 'lugar_nacimiento_nombre'));
        igual('nombres: un lugar que no está en el volcado queda sin nombre', null, $clave($pn, 'lugar_muerte_nombre'));
        igual('nombres: el identificador del lugar se conserva', 'Q2887', $pn['lugar_nacimiento']);
        $porId = [];
        $parientesNombrados = Json::en($pn, 'parientes');
        foreach (is_array($parientesNombrados) ? $parientesNombrados : [] as $par) {
            $porId[Json::texto($par, 'id') ?? ''] = Json::en($par, 'nombre');
        }
        igual('nombres: un pariente fallecido sí se nombra', 'Pedro Ficticio', $clave($porId, 'Q2'));
        igual('nombres: un pariente que puede estar vivo NO se nombra', null, $clave($porId, 'Q3'));
        igual('nombres: un pariente que no está en el volcado queda sin nombre', null, $clave($porId, 'Q555'));
        $avisosNombres = Json::en($pn, 'avisos');
        igual('nombres: avisa que hay parientes sin nombre', true, is_array($avisosNombres) && in_array('hay parientes sin nombre: pueden estar vivos o no estar en el volcado', $avisosNombres, true));
        igual('nombres: cuenta lo resuelto (lugar, padre, hijo, cónyuge) y lo pendiente', [4, ['Q99999', 'Q555']], [$n['resueltos'], $n['pendientes']]);
        $ex = Wikidata::resolverNombres($volcadoNombres, [$base], Exclusiones::desdeTexto("wikidata:Q7\n"));
        $parientesEx = Json::en($ex['perfiles'][0], 'parientes');
        igual('nombres: un pariente excluido se quita del perfil', ['Q2', 'Q3', 'Q555'], array_column(is_array($parientesEx) ? $parientesEx : [], 'id'));
        igual('nombres: sin identificadores que pedir no se abre el volcado', [], Wikidata::resolverNombres(MUESTRAS . '/no-existe.json', [['red' => 'wikidata', 'parientes' => []]])['pendientes']);
        try {
            Wikidata::resolverNombres(MUESTRAS . '/no-existe.json', [$base]);
            igual('nombres: volcado inexistente lanza', true, false);
        } catch (RuntimeException) {
            igual('nombres: volcado inexistente lanza', true, true);
        }
    },

    'wikidata-nombres.php' => static function (): void {
        $tmp = carpetaTemporal();
        $base = fichaDeWikidata();
        $volcadoNombres = MUESTRAS . '/wikidata-nombres-muestra.json';
        file_put_contents("$tmp/wd.jsonl", json_encode($base, Lote::JSON) . "\n");
        [$codigo, $salida] = correr('wikidata-nombres', [$volcadoNombres, "$tmp/wd.jsonl"]);
        igual('wikidata-nombres.php: sale con 0 y un perfil con el lugar nombrado', [0, 1, true], [$codigo, count($salida), str_contains($salida[0] ?? '', '"lugar_nacimiento_nombre":"Santiago de Chile"')]);
        // Una línea que no es un objeto JSON no se pierde ni se convierte en otra cosa: sale tal cual y se cuenta
        file_put_contents("$tmp/wd-mixto.jsonl", json_encode($base, Lote::JSON) . "\n[1,2]\nno es json\n\n");
        [$codigo, $salida, $errores] = correr('wikidata-nombres', [$volcadoNombres, "$tmp/wd-mixto.jsonl"]);
        igual('wikidata-nombres.php: las líneas ilegibles salen tal cual y se avisa', [0, '[1,2]', 'no es json', true],
            [$codigo, $salida[1] ?? null, $salida[2] ?? null, str_contains($errores[0] ?? '', '2 líneas que no son un objeto JSON')]);
        // Un volcado cortado (sin su «]» final) que no trae todo lo pedido no se da por bueno
        $lineasDelVolcado = (array) file($volcadoNombres, FILE_IGNORE_NEW_LINES);
        igual('nombres: la muestra termina en «]»', ']', end($lineasDelVolcado));
        file_put_contents("$tmp/cortado.json", implode("\n", array_map('strval', array_slice($lineasDelVolcado, 0, 1))) . "\n");
        [$codigo, , $errores] = correr('wikidata-nombres', ["$tmp/cortado.json", "$tmp/wd.jsonl"]);
        igual('wikidata-nombres.php: un volcado cortado sale con 1 y lo dice', [1, true], [$codigo, str_contains(implode(' ', $errores), 'termina sin su «]» final')]);
        $quiero = ['Q999999' => true];
        $completo = true;
        Wikidata::leerNombres($volcadoNombres, $quiero, $completo);
        igual('nombres: completo si llegó al «]» aunque no halló el nombre', true, $completo);
        Wikidata::leerNombres("$tmp/cortado.json", $quiero, $completo);
        igual('nombres: incompleto si faltan nombres y no hay «]»', false, $completo);
        [$codigo] = correr('wikidata-nombres', ['https://dumps.wikimedia.org/x.json', "$tmp/wd.jsonl"]);
        igual('wikidata-nombres.php: rechaza una URL', 2, $codigo);
    },

    'wikidata-nombres.php: da lo mismo que resolverNombres(), y un archivo grande no sube la memoria' => static function (): void {
        $tmp = carpetaTemporal();
        $volcadoNombres = MUESTRAS . '/wikidata-nombres-muestra.json';
        $muchos = [];
        for ($i = 0; $i < 3000; $i++) {
            $muchos[] = ['red' => 'wikidata', 'url' => "https://www.wikidata.org/wiki/Q{$i}0001", 'usuario' => "Q{$i}0001", 'nombre' => "Ficticio {$i}",
                'lugar_nacimiento' => 'Q2887', 'avisos' => [], 'parientes' => [['relacion' => 'padre', 'nombre' => null, 'id' => 'Q2']]];
        }
        file_put_contents("$tmp/wd-muchos.jsonl", implode("\n", array_map(static fn (array $p): string => json_encode($p, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $muchos)) . "\n");
        $esperado = Wikidata::resolverNombres($volcadoNombres, $muchos)['perfiles'];
        [$codigo, $salidaMuchos] = correr('wikidata-nombres', [$volcadoNombres, "$tmp/wd-muchos.jsonl"]);
        $obtenido = array_map(static fn (string $l): mixed => json_decode($l, true), $salidaMuchos);
        igual('wikidata-nombres.php (streaming): 3000 perfiles dan lo mismo que resolverNombres()', [0, true], [$codigo, $obtenido === json_decode(json_encode($esperado, JSON_UNESCAPED_UNICODE) ?: '', true)]);
        [$codigo] = correr('wikidata-nombres', [$volcadoNombres, "$tmp/no-existe.jsonl"]);
        igual('wikidata-nombres.php (streaming): un archivo de perfiles que no existe sale con 1', 1, $codigo);
    },
];
