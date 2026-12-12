<?php

declare(strict_types=1);

namespace Efemerides\Pruebas;

use Efemerides\Efemerides;

/**
 * Contra JPL Horizons, sin pasar por JS: cada cuerpo, en las 157 fechas de datos/estatico/referencia-horizons.json. Primero
 * solo el modelo (la referencia leída como TT, a menos de 1°); después de punta a punta, con ΔT (a menos de la incertidumbre
 * que declara el modelo). Devuelve el peor error de cada una, en grados.
 *
 * @param array<string, mixed> $referencia
 * @return array{modelo: float, puntaAPunta: float}
 */
function comprobarContraHorizons(array $referencia): array
{
    $cuerpos = Efemerides::cuerpos();

    $peorDelModelo = 0.0;
    foreach ($referencia['jds'] as $jdTT) {
        $longitudes = Efemerides::longitudes($jdTT - Efemerides::deltaT($jdTT) / 86400);
        foreach ($cuerpos as $cuerpo) {
            $error = abs(diferencia($longitudes[$cuerpo], $referencia['longitudes'][$cuerpo][(string) $jdTT]));
            $peorDelModelo = max($peorDelModelo, $error);
            if ($error >= 1) {
                Comprobador::fallo("Horizons: $cuerpo en jd $jdTT se aleja " . round($error, 3) . '°');
            }
        }
    }
    Comprobador::contar(count($referencia['jds']) * count($cuerpos));
    Comprobador::igual(true, $peorDelModelo < 0.7, "el peor error contra Horizons ({$peorDelModelo}°) debería quedar bajo 0,7°");

    // De punta a punta (con ΔT): cada cuerpo queda dentro de la incertidumbre que declara el modelo.
    $peorDePuntaAPunta = 0.0;
    foreach ($referencia['jds'] as $jd) {
        $longitudes = Efemerides::longitudes((float) $jd);
        foreach ($cuerpos as $cuerpo) {
            $error = abs(diferencia($longitudes[$cuerpo], $referencia['longitudes_ut'][$cuerpo][(string) $jd]));
            $peorDePuntaAPunta = max($peorDePuntaAPunta, $error);
            $tope = Efemerides::incertidumbre($cuerpo, (float) $jd);
            if ($error > $tope) {
                Comprobador::fallo("Horizons (UT): $cuerpo en jd $jd se aleja " . round($error, 3) . "°, más que su incertidumbre declarada de {$tope}°");
            }
        }
    }
    Comprobador::contar(count($referencia['jds']) * count($cuerpos));

    return ['modelo' => $peorDelModelo, 'puntaAPunta' => $peorDePuntaAPunta];
}
