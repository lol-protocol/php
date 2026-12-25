<?php

declare(strict_types=1);

use ParsingFbInMas\Cli;
use ParsingFbInMas\Json;
use ParsingFbInMas\Lote;

/** Piezas pequeñas: Json, Cli, Lote, y una guarda del código. */
return [
    'Json' => static function (): void {
        igual('JSON: sin escapar tildes ni barras', 'María https://x/y', json_decode((string) json_encode('María https://x/y', Lote::JSON)));
        igual('JSON: la salida literal conserva la tilde y la barra', '"María https://x/y"', json_encode('María https://x/y', Lote::JSON));
        foreach ([['{"a":1}', ['a' => 1]], ['{}', []], ['[1,2]', null], ['no es json', null], ['"texto"', null], ['{"0":1,"a":2}', ['a' => 2]]] as [$linea, $objeto]) {
            igual("Json::objeto({$linea})", $objeto, Json::objeto($linea));
        }
        igual('Json::lista: un arreglo se devuelve; falta, texto o null dan []', [['x'], [], [], []], [
            Json::lista(['a' => ['x']], 'a'), Json::lista(['a' => ['x']], 'b'), Json::lista(['a' => 'texto'], 'a'), Json::lista(null, 'a'),
        ]);
    },

    'Cli::valor: el valor de «--nombre=valor» (aunque sea vacío), y null si es otra opción o no lleva «=»' => static function (): void {
        igual('Cli::valor', ['x', '', null, null, 'a=b'], [Cli::valor('--n=x', '--n'), Cli::valor('--n=', '--n'), Cli::valor('--n', '--n'), Cli::valor('--nn=x', '--n'), Cli::valor('--n=a=b', '--n')]);
    },

    'Lote: archivos de una carpeta' => static function (): void {
        $f = Lote::abrir(MUESTRAS . '/wikidata-muestra.json');
        igual('Lote::abrir: un archivo se abre; uno que no existe o una carpeta dan false', [true, false, false], [is_resource($f), Lote::abrir(MUESTRAS . '/no-existe.html'), Lote::abrir(MUESTRAS)]);
        if (is_resource($f)) {
            fclose($f);
        }
        igual('Lote::leer: el contenido de un archivo; false si no existe o es una carpeta', [true, false, false], [
            Lote::leer(MUESTRAS . '/wikidata-muestra.json') !== false, Lote::leer(MUESTRAS . '/no-existe.html'), Lote::leer(MUESTRAS),
        ]);
        $archivos = Lote::archivos([MUESTRAS]);
        $esperados = glob(MUESTRAS . '/*.html') ?: [];
        sort($esperados, SORT_STRING);
        igual('lote: la carpeta se expande exactamente a sus .html, en orden', $esperados, $archivos);
        igual('lote: hay muestras que probar', true, $esperados !== []);
        igual('lote: no incluye el volcado .json', false, in_array(MUESTRAS . '/wikidata-muestra.json', $archivos, true));
    },

    'ninguna variable lleva pegada una letra no ASCII' => static function (): void {
        // Una comilla angular pegada a una variable en un texto con comillas dobles hace que PHP la lea como parte del nombre (pasó cuatro veces)
        $conVariableMal = [];
        foreach (glob(__DIR__ . '/../../{src,src/Analizador,bin,pruebas,pruebas/ayudas,pruebas/temas}/*.php', GLOB_BRACE) ?: [] as $archivoRevisado) {
            if (preg_match('/\$[A-Za-z_]\w*[\x80-\xFF]/', (string) file_get_contents($archivoRevisado)) === 1) {
                $conVariableMal[] = basename($archivoRevisado);
            }
        }
        igual('código: ninguna variable lleva pegado un carácter no ASCII (PHP lo lee como parte del nombre)', [], $conVariableMal);
    },
];
