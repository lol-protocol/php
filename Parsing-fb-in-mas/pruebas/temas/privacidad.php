<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;
use ParsingFbInMas\Metadatos;
use ParsingFbInMas\Perfil;

/** Lo que no se debe llevar de una página, sobre todo de una persona que puede estar viva. */
return [
    'correo, teléfono y nacimiento no salen' => static function (): void {
        $g = Detector::analizar(muestra('generico'))->aArreglo();
        $json = (string) json_encode($g, JSON_UNESCAPED_UNICODE);
        igual('privacidad: el correo no sale', false, str_contains($json, 'elena@example.org'));
        igual('privacidad: el teléfono no sale', false, str_contains($json, '+56 9'));
        igual('privacidad: la fecha de nacimiento no sale', false, str_contains($json, '1980'));
        $persona = Metadatos::leer(muestra('generico'))['persona'];
        igual('privacidad: la lista blanca de Metadatos', ['nombre', 'titular', 'descripcion', 'lugar'], array_keys($persona ?? []));
        foreach (['facebook-id', 'linkedin', 'twitter', 'instagram', 'generico'] as $red) {
            $perfil = Detector::analizar(muestra($red))->aArreglo();
            igual('todo perfil sale como posiblemente vivo', true, $perfil['posiblemente_vivo']);
            igual('todo perfil sale pendiente de revisión humana', true, $perfil['revision_humana']);
        }
    },

    'una persona viva con fechas en la página: no se guardan' => static function (): void {
        $vv = Detector::analizar(muestra('vivo-con-fechas'))->aArreglo();
        igual('vivo: sin nacimiento', null, $vv['nacimiento']);
        igual('vivo: sin lugar de nacimiento', null, $vv['lugar_nacimiento']);
        igual('vivo: sigue como posiblemente vivo', true, $vv['posiblemente_vivo']);
    },

    'Perfil hace cumplir la regla de las fechas' => static function (): void {
        $sinMuerte = new Perfil('x', null, null, 'Fulano', null, null, null, null, [], '1985-05-05', null, 'Temuco', 'Santiago', [['relacion' => 'madre', 'nombre' => null, 'id' => 'Q2']]);
        $a = $sinMuerte->aArreglo();
        igual('perfil: sin muerte descarta el nacimiento', null, $a['nacimiento']);
        igual('perfil: sin muerte descarta ambos lugares', [null, null], [$a['lugar_nacimiento'], $a['lugar_muerte']]);
        igual('perfil: sin muerte descarta los parientes', [], $a['parientes']);
        igual('perfil: sin muerte sigue como posiblemente vivo', true, $a['posiblemente_vivo']);
        $conMuerte = new Perfil('x', null, null, 'Fulano', null, null, null, null, [], '1850', '1920', 'Temuco', 'Santiago', [['relacion' => 'madre', 'nombre' => null, 'id' => 'Q2']]);
        igual('perfil: con muerte conserva todo', ['1850', 'Temuco', 1], [$conMuerte->nacimiento, $conMuerte->lugarNacimiento, count($conMuerte->parientes)]);
    },
];
