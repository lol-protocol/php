<?php

declare(strict_types=1);

use ParsingFbInMas\Exclusiones;
use ParsingFbInMas\Lote;

/** Las pruebas de lo retirado: estaban en temas/exclusiones.php y temas/apoyos.php. */
return [
    'Exclusiones::filtrar()' => static function (): void {
        $lista = Exclusiones::desdeTexto("twitter:DanaEjemplo\n");
        $f = $lista->filtrar([['url' => 'https://x.com/danaejemplo', 'red' => 'twitter', 'usuario' => 'danaejemplo'], ['url' => 'https://x.com/otra', 'red' => 'twitter', 'usuario' => 'otra']]);
        igual('exclusiones: filtrar deja a la otra y cuenta uno', [1, 1], [count($f['perfiles']), $f['excluidos']]);
    },

    'Lote::sinRepetidos()' => static function (): void {
        $dup = Lote::sinRepetidos([
            ['url' => 'https://www.Facebook.com/ana/', 'n' => 1],
            ['url' => 'http://facebook.com/ana', 'n' => 2],
            ['url' => null, 'n' => 3],
            ['url' => null, 'n' => 4],
        ]);
        igual('lote: misma URL aunque cambie mayúscula, www, http y barra', [1, 3, 4], array_column($dup['perfiles'], 'n'));
        igual('lote: cuenta los repetidos', 1, $dup['repetidos']);
    },
];
