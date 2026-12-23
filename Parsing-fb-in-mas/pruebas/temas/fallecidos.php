<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;
use ParsingFbInMas\Perfil;
use ParsingFbInMas\WikiTreeApi;

/** Fuentes de personas fallecidas. */
return [
    'find a grave y wikitree (microdatos de schema.org)' => static function (): void {
        $w = Detector::analizar(muestra('wikitree'))->aArreglo();
        igual('wikitree: red', 'wikitree', $w['red']);
        igual('wikitree: nombre (no el «name» del lugar anidado)', 'María González Ficticia', $w['nombre']);
        igual('wikitree: identificador', 'Gonzalez-1234', $w['usuario']);
        igual('wikitree: nacimiento', '1850-03-02', $w['nacimiento']);
        igual('wikitree: muerte', '1920-07-15', $w['muerte']);
        igual('wikitree: lugar de nacimiento anidado', 'Valparaíso, Chile', $w['lugar_nacimiento']);
        igual('wikitree: lugar de muerte', 'Santiago, Chile', $w['lugar_muerte']);
        igual('wikitree: fallecida ya no es «posiblemente viva»', false, $w['posiblemente_vivo']);
        igual('wikitree: aun así pide revisión', true, $w['revision_humana']);
        $fg = Detector::analizar(muestra('findagrave'))->aArreglo();
        igual('findagrave: número de memorial', '99999', $fg['usuario']);
        igual('findagrave: nacimiento solo con año', '1851', $fg['nacimiento']);
        igual('findagrave: muerte', '1920-07-16', $fg['muerte']);
    },

    'billiongraves y obituarios' => static function (): void {
        $bg = Detector::analizar(muestra('billiongraves'))->aArreglo();
        igual('billiongraves: red, número de registro y nombre', ['billiongraves', '12345678', 'Maria Ficticia'], [$bg['red'], $bg['usuario'], $bg['nombre']]);
        igual('billiongraves: fechas y lugar de una fallecida', ['1851-04-02', '1921-09-30', 'Valparaiso, Chile', false], [$bg['nacimiento'], $bg['muerte'], $bg['lugar_nacimiento'], $bg['posiblemente_vivo']]);
        $ob = Detector::analizar(muestra('obituario'))->aArreglo();
        igual('obituario: lo toma el analizador genérico (JSON-LD con deathDate)', ['generico', 'Ana Ficticia', '2020-03-02', false], [$ob['red'], $ob['nombre'], $ob['muerte'], $ob['posiblemente_vivo']]);
        igual('obituario: el correo y el teléfono no salen', false, str_contains((string) json_encode($ob), 'familia@') || str_contains((string) json_encode($ob), '+56 9'));
    },

    'wikitree por su API (respuesta JSON guardada)' => static function (): void {
        $wt = array_map(static fn (Perfil $p): array => $p->aArreglo(), WikiTreeApi::desdeJson((string) file_get_contents(MUESTRAS . '/wikitree-api.json'), '2026-11-11'));
        igual('wikitree api: tres perfiles', 3, count($wt));
        igual('wikitree api: nombre completo, usuario y url', ['María Rosa Ficticia', 'Ficticia-1', 'https://www.wikitree.com/wiki/Ficticia-1'], [$wt[0]['nombre'], $wt[0]['usuario'], $wt[0]['url']]);
        igual('wikitree api: fecha de nacimiento con mes y sin día', '1850-03', $wt[0]['nacimiento']);
        igual('wikitree api: fecha de muerte solo con año', '1920', $wt[0]['muerte']);
        igual('wikitree api: lugares', ['Valparaíso, Chile', 'Santiago, Chile'], [$wt[0]['lugar_nacimiento'], $wt[0]['lugar_muerte']]);
        igual('wikitree api: solo el padre que existe (la madre es 0)', [['relacion' => 'padre', 'nombre' => null, 'id' => '1002']], $wt[0]['parientes']);
        igual('wikitree api: fallecida', false, $wt[0]['posiblemente_vivo']);
        igual('wikitree api: una persona viva no filtra fecha, lugar ni parientes', [null, null, [], true], [$wt[1]['nacimiento'], $wt[1]['lugar_nacimiento'], $wt[1]['parientes'], $wt[1]['posiblemente_vivo']]);
        igual('wikitree api: muerte desconocida («0000-00-00») no cuenta como fallecida y no filtra el nacimiento', [null, null, true], [$wt[2]['muerte'], $wt[2]['nacimiento'], $wt[2]['posiblemente_vivo']]);
        igual('wikitree api: un perfil privado avisa que no tiene nombre', true, str_starts_with($wt[2]['avisos'][0] ?? '', 'sin nombre'));
        igual('wikitree api: un objeto suelto con «profile» también sirve', 1, count(WikiTreeApi::desdeJson('{"profile":{"Name":"Uno-1","FirstName":"Uno"}}')));
        igual('wikitree api: una lista de perfiles sueltos también sirve', 2, count(WikiTreeApi::desdeJson('[{"Name":"A-1"},{"Name":"B-2"}]')));
        foreach (['no es json', '[]', '[{"status":"Permission denied"}]', '"texto"'] as $malo) {
            try {
                WikiTreeApi::desdeJson($malo);
                igual("wikitree api: «{$malo}» lanza", true, false);
            } catch (RuntimeException) {
                igual("wikitree api: «{$malo}» lanza", true, true);
            }
        }
    },
];
