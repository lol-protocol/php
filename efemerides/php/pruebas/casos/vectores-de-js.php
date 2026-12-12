<?php

declare(strict_types=1);

namespace Efemerides\Pruebas;

use Efemerides\Efemerides;

/**
 * Todo lo que JS responde en datos/generado/vectores.json (que genera herramientas/generar.js con js/efemerides.js): si PHP y JS
 * difieren en una sola de esas respuestas, falla. Los números con decimales se comparan con una tolerancia de 1e-7 (el seno y
 * el coseno de PHP y de Node pueden diferir en la última cifra); los signos y las fases, exactos.
 *
 * @param array<string, mixed> $vectores
 */
function comprobarVectoresDeJs(array $vectores): void
{
    $tolerancia = 1e-7;
    Comprobador::igual($vectores['version'], Efemerides::version(), 'versión del modelo');

    foreach ($vectores['fechas_validas'] as $f) {
        $nombre = "{$f['calendario']} {$f['anio']}-{$f['mes']}-{$f['dia']}";
        Comprobador::cerca($f['jd'], Efemerides::validarFecha($f['anio'], $f['mes'], $f['dia'], $f['calendario']), 1e-9, "día juliano de $nombre");
        $v = Efemerides::fechaDeDiaJuliano($f['jd'], $f['calendario']);
        Comprobador::igual([$f['anio'], $f['mes'], (float) $f['dia']], [$v['anio'], $v['mes'], $v['dia']], "fecha de vuelta de $nombre");
    }

    foreach ($vectores['fechas_invalidas'] as $f) {
        Comprobador::lanza(fn () => Efemerides::validarFecha($f['anio'], $f['mes'], $f['dia'], $f['calendario']), "fecha inválida {$f['calendario']} {$f['anio']}-{$f['mes']}-{$f['dia']}");
    }

    foreach ($vectores['conversiones'] as $c) {
        $r = Efemerides::convertirFecha($c['anio'], $c['mes'], $c['dia'], $c['desde'], $c['hacia']);
        Comprobador::igual($c['resultado'], [$r['anio'], $r['mes'], $r['dia']], "conversión de {$c['desde']} {$c['anio']}-{$c['mes']}-{$c['dia']} a {$c['hacia']}");
    }

    foreach ($vectores['eras'] as $e) {
        Comprobador::igual($e['astronomico'], Efemerides::anioAstronomico($e['anio'], $e['era']), "año astronómico de {$e['anio']} {$e['era']}");
    }

    foreach ($vectores['posiciones'] as $p) {
        $donde = "jd {$p['jd']} {$p['sistema']}";
        $r = Efemerides::posiciones((float) $p['jd'], $p['sistema']);
        foreach ($p['cuerpos'] as $c => $esperado) {
            Comprobador::igual($esperado['signo'], $r['cuerpos'][$c]['signo'], "signo de $c en $donde");
            Comprobador::cerca($esperado['longitud'], $r['cuerpos'][$c]['longitud'], $tolerancia, "longitud de $c en $donde");
            Comprobador::cerca($esperado['grado'], $r['cuerpos'][$c]['grado'], $tolerancia, "grado de $c en $donde");
            Comprobador::cerca($esperado['margen_grados'], $r['cuerpos'][$c]['margen_grados'], $tolerancia, "margen de $c en $donde");
            Comprobador::igual($esperado['signo_vecino'], $r['cuerpos'][$c]['signo_vecino'], "signo vecino de $c en $donde");
            Comprobador::cerca($esperado['incertidumbre_grados'], $r['cuerpos'][$c]['incertidumbre_grados'], $tolerancia, "incertidumbre de $c en $donde");
            Comprobador::igual($esperado['dudoso'], $r['cuerpos'][$c]['dudoso'], "dudoso de $c en $donde");
        }
        Comprobador::igual($p['luna']['fase'], $r['luna']['fase'], "fase en $donde");
        Comprobador::cerca($p['luna']['elongacion'], $r['luna']['elongacion'], $tolerancia, "elongación en $donde");
        Comprobador::cerca($p['luna']['iluminacion'], $r['luna']['iluminacion'], $tolerancia, "iluminación en $donde");
    }

    foreach ($vectores['dias'] as $d) {
        $donde = "{$d['calendario']} {$d['anio']}-{$d['mes']}-{$d['dia']} " . json_encode($d['opciones']);
        $r = Efemerides::posicionesDeUnaFecha($d['anio'], $d['mes'], $d['dia'], $d['calendario'], $d['opciones']);
        Comprobador::igual($d['preciso'], $r['preciso'], "preciso de $donde");
        Comprobador::igual($d['fase'], $r['luna']['fase'], "fase de $donde");
        Comprobador::igual($d['fecha_calculada'], $r['fecha_calculada'], "fecha calculada de $donde");
        foreach ($d['signos'] as $c => $signos) {
            Comprobador::igual($signos, $r['signos'][$c], "signos de $c en $donde");
            Comprobador::cerca($d['longitudes'][$c], $r['cuerpos'][$c]['longitud'], $tolerancia, "longitud de $c en $donde");
        }
    }

    foreach ($vectores['estilo_antiguo'] as $e) {
        $donde = "estilo antiguo {$e['anio']}-{$e['mes']}-{$e['dia']}";
        Comprobador::igual($e['anio_moderno'], Efemerides::anioDeEstiloAntiguo($e['anio'], $e['mes'], $e['dia']), "año moderno de $donde");
        Comprobador::igual($e['doble_fecha'], Efemerides::dobleFecha($e['anio'], $e['mes'], $e['dia']), "doble fecha de $donde");
    }

    foreach ($vectores['estilo_antiguo_invalidos'] as $e) {
        Comprobador::lanza(fn () => Efemerides::anioDeEstiloAntiguo($e['anio'], $e['mes'], $e['dia']), "anioDeEstiloAntiguo {$e['anio']}-{$e['mes']}-{$e['dia']}");
        Comprobador::lanza(fn () => Efemerides::dobleFecha($e['anio'], $e['mes'], $e['dia']), "dobleFecha {$e['anio']}-{$e['mes']}-{$e['dia']}");
    }

    foreach ($vectores['incertidumbres'] as $i) {
        $jd = Efemerides::diaJuliano($i['anio'], 6, 1.0, 'gregoriano');
        Comprobador::cerca($i['grados'], Efemerides::incertidumbre($i['cuerpo'], $jd), 1e-12, "incertidumbre de {$i['cuerpo']} en {$i['anio']}");
    }
}
