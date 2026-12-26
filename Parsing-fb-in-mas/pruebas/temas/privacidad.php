<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;
use ParsingFbInMas\Fechas;
use ParsingFbInMas\Metadatos;
use ParsingFbInMas\Perfil;

/** Lo que no se debe llevar de una página, sobre todo de una persona que puede estar viva. */
return [
    'una fecha de muerte de relleno no hace fallecida a la persona' => static function (): void {
        foreach (['0000', '0000-00-00', '1850-13-45', 'desconocida'] as $relleno) {
            $html = '<script type="application/ld+json">{"@type":"Person","name":"Ana Ejemplo","birthDate":"1800-01-01","birthPlace":"Valparaíso","deathDate":"' . $relleno . '"}</script>';
            $p = Detector::analizar($html, '2026-01-01', false)->aArreglo();
            igual("muerte «{$relleno}»: sigue posiblemente viva, sin fechas ni lugares", [true, null, null, null], [$p['posiblemente_vivo'], $p['muerte'], $p['nacimiento'], $p['lugar_nacimiento']]);
        }
        igual('Fechas::normalizar', ['1850-03-02', '1850-03', '1850', '1850', null, null, null, null, '1850-03-02'], array_map(Fechas::normalizar(...),
            ['1850-03-02', '1850-03-00', '1850-00-00', '1850', '0000-00-00', '1850-13-01', 'hoy', null, ' 1850-03-02T10:00 ']));
        igual('Fechas::normalizar: días que no existen y años de cinco cifras dan null (no prueban una muerte)', [null, null, null, null, '1852-02-29', '1850-04-30'], array_map(Fechas::normalizar(...),
            ['1850-02-30', '1851-02-29', '1850-04-31', '12345-01-01', '1852-02-29', '1850-04-30']));
        $html = '<script type="application/ld+json">{"@type":"Person","name":"Ana Ejemplo","deathDate":"1850-02-30"}</script>';
        igual('una muerte con día imposible («1850-02-30») no da por fallecida a la persona', [true, null], [Detector::analizar($html, '2026-01-01', false)->aArreglo()['posiblemente_vivo'], Detector::analizar($html, '2026-01-01', false)->aArreglo()['muerte']]);
    },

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
