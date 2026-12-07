<?php

declare(strict_types=1);

/**
 * Pruebas del port a PHP, sin dependencias. Uso, desde esta carpeta: php pruebas/ejecutar.php
 *
 * Casi todo lo comprueba contra datos/vectores.json, que genera generar.js con js/efemerides.js: si PHP y JS difieren en
 * una sola de esas respuestas, falla. Los números con decimales se comparan con una tolerancia de 1e-7 (el seno y el
 * coseno de PHP y de Node pueden diferir en la última cifra); los signos y las fases, exactos. Aparte van los casos de
 * error y la comprobación contra JPL Horizons (datos/referencia-horizons.json), que no depende de JS.
 */

require __DIR__ . '/../src/Efemerides.php';

use Efemerides\Efemerides;

$fallos = [];
$comprobaciones = 0;

function igual(mixed $esperado, mixed $obtenido, string $donde): void
{
    global $fallos, $comprobaciones;
    $comprobaciones++;
    if ($esperado !== $obtenido) {
        $fallos[] = "$donde: esperado " . json_encode($esperado, JSON_UNESCAPED_UNICODE) . ', obtenido ' . json_encode($obtenido, JSON_UNESCAPED_UNICODE);
    }
}

function cerca(float $esperado, float $obtenido, float $tolerancia, string $donde): void
{
    global $fallos, $comprobaciones;
    $comprobaciones++;
    if (abs($esperado - $obtenido) > $tolerancia) {
        $fallos[] = "$donde: esperado $esperado ± $tolerancia, obtenido $obtenido";
    }
}

function lanza(callable $f, string $donde): void
{
    global $fallos, $comprobaciones;
    $comprobaciones++;
    try {
        $f();
        $fallos[] = "$donde: tendría que lanzar una excepción";
    } catch (Throwable) {
        // bien
    }
}

function diferencia(float $a, float $b): float
{
    return fmod(fmod($a - $b + 540, 360) + 360, 360) - 180;
}

/** @return array<string, mixed> */
function leerJson(string $ruta): array
{
    $texto = file_get_contents($ruta);
    if ($texto === false) {
        throw new RuntimeException("no se puede leer $ruta");
    }
    return json_decode($texto, true, 512, JSON_THROW_ON_ERROR);
}

$vectores = leerJson(__DIR__ . '/../../datos/vectores.json');
$referencia = leerJson(__DIR__ . '/../../datos/referencia-horizons.json');
const TOL = 1e-7;

igual($vectores['version'], Efemerides::version(), 'versión del modelo');

foreach ($vectores['fechas_validas'] as $f) {
    $nombre = "{$f['calendario']} {$f['anio']}-{$f['mes']}-{$f['dia']}";
    cerca($f['jd'], Efemerides::validarFecha($f['anio'], $f['mes'], $f['dia'], $f['calendario']), 1e-9, "día juliano de $nombre");
    $v = Efemerides::fechaDeDiaJuliano($f['jd'], $f['calendario']);
    igual([$f['anio'], $f['mes'], (float) $f['dia']], [$v['anio'], $v['mes'], $v['dia']], "fecha de vuelta de $nombre");
}

foreach ($vectores['fechas_invalidas'] as $f) {
    lanza(fn () => Efemerides::validarFecha($f['anio'], $f['mes'], $f['dia'], $f['calendario']), "fecha inválida {$f['calendario']} {$f['anio']}-{$f['mes']}-{$f['dia']}");
}

foreach ($vectores['conversiones'] as $c) {
    $r = Efemerides::convertirFecha($c['anio'], $c['mes'], $c['dia'], $c['desde'], $c['hacia']);
    igual($c['resultado'], [$r['anio'], $r['mes'], $r['dia']], "conversión de {$c['desde']} {$c['anio']}-{$c['mes']}-{$c['dia']} a {$c['hacia']}");
}

foreach ($vectores['eras'] as $e) {
    igual($e['astronomico'], Efemerides::anioAstronomico($e['anio'], $e['era']), "año astronómico de {$e['anio']} {$e['era']}");
}

foreach ($vectores['posiciones'] as $p) {
    $donde = "jd {$p['jd']} {$p['sistema']}";
    $r = Efemerides::posiciones((float) $p['jd'], $p['sistema']);
    foreach ($p['cuerpos'] as $c => $esperado) {
        igual($esperado['signo'], $r['cuerpos'][$c]['signo'], "signo de $c en $donde");
        cerca($esperado['longitud'], $r['cuerpos'][$c]['longitud'], TOL, "longitud de $c en $donde");
        cerca($esperado['grado'], $r['cuerpos'][$c]['grado'], TOL, "grado de $c en $donde");
        cerca($esperado['margen_grados'], $r['cuerpos'][$c]['margen_grados'], TOL, "margen de $c en $donde");
        igual($esperado['signo_vecino'], $r['cuerpos'][$c]['signo_vecino'], "signo vecino de $c en $donde");
        cerca($esperado['incertidumbre_grados'], $r['cuerpos'][$c]['incertidumbre_grados'], TOL, "incertidumbre de $c en $donde");
        igual($esperado['dudoso'], $r['cuerpos'][$c]['dudoso'], "dudoso de $c en $donde");
    }
    igual($p['luna']['fase'], $r['luna']['fase'], "fase en $donde");
    cerca($p['luna']['elongacion'], $r['luna']['elongacion'], TOL, "elongación en $donde");
    cerca($p['luna']['iluminacion'], $r['luna']['iluminacion'], TOL, "iluminación en $donde");
}

foreach ($vectores['dias'] as $d) {
    $donde = "{$d['calendario']} {$d['anio']}-{$d['mes']}-{$d['dia']} " . json_encode($d['opciones']);
    $r = Efemerides::posicionesDeUnaFecha($d['anio'], $d['mes'], $d['dia'], $d['calendario'], $d['opciones']);
    igual($d['preciso'], $r['preciso'], "preciso de $donde");
    igual($d['fase'], $r['luna']['fase'], "fase de $donde");
    igual($d['fecha_calculada'], $r['fecha_calculada'], "fecha calculada de $donde");
    foreach ($d['signos'] as $c => $signos) {
        igual($signos, $r['signos'][$c], "signos de $c en $donde");
        cerca($d['longitudes'][$c], $r['cuerpos'][$c]['longitud'], TOL, "longitud de $c en $donde");
    }
}

foreach ($vectores['estilo_antiguo'] as $e) {
    $donde = "estilo antiguo {$e['anio']}-{$e['mes']}-{$e['dia']}";
    igual($e['anio_moderno'], Efemerides::anioDeEstiloAntiguo($e['anio'], $e['mes'], $e['dia']), "año moderno de $donde");
    igual($e['doble_fecha'], Efemerides::dobleFecha($e['anio'], $e['mes'], $e['dia']), "doble fecha de $donde");
}

foreach ($vectores['estilo_antiguo_invalidos'] as $e) {
    lanza(fn () => Efemerides::anioDeEstiloAntiguo($e['anio'], $e['mes'], $e['dia']), "anioDeEstiloAntiguo {$e['anio']}-{$e['mes']}-{$e['dia']}");
    lanza(fn () => Efemerides::dobleFecha($e['anio'], $e['mes'], $e['dia']), "dobleFecha {$e['anio']}-{$e['mes']}-{$e['dia']}");
}

foreach ($vectores['incertidumbres'] as $i) {
    $jd = Efemerides::diaJuliano($i['anio'], 6, 1.0, 'gregoriano');
    cerca($i['grados'], Efemerides::incertidumbre($i['cuerpo'], $jd), 1e-12, "incertidumbre de {$i['cuerpo']} en {$i['anio']}");
}

// Contra JPL Horizons, sin pasar por JS: cada cuerpo, en las 157 fechas, a menos de 1°.
$peor = 0.0;
foreach ($referencia['jds'] as $jdTT) {
    $l = Efemerides::longitudes($jdTT - Efemerides::deltaT($jdTT) / 86400);
    foreach (Efemerides::cuerpos() as $c) {
        $d = abs(diferencia($l[$c], $referencia['longitudes'][$c][(string) $jdTT]));
        $peor = max($peor, $d);
        if ($d >= 1) {
            $fallos[] = "Horizons: $c en jd $jdTT se aleja " . round($d, 3) . '°';
        }
    }
}
$comprobaciones += count($referencia['jds']) * count(Efemerides::cuerpos());
igual(true, $peor < 0.7, "el peor error contra Horizons ({$peor}°) debería quedar bajo 0,7°");

// De punta a punta (con ΔT): cada cuerpo, en las 157 fechas, queda dentro de la incertidumbre que declara el modelo.
$peorUT = 0.0;
foreach ($referencia['jds'] as $jd) {
    $l = Efemerides::longitudes((float) $jd);
    foreach (Efemerides::cuerpos() as $c) {
        $d = abs(diferencia($l[$c], $referencia['longitudes_ut'][$c][(string) $jd]));
        $peorUT = max($peorUT, $d);
        $tope = Efemerides::incertidumbre($c, (float) $jd);
        if ($d > $tope) {
            $fallos[] = "Horizons (UT): $c en jd $jd se aleja " . round($d, 3) . "°, más que su incertidumbre declarada de {$tope}°";
        }
    }
}
$comprobaciones += count($referencia['jds']) * count(Efemerides::cuerpos());

// Ejemplos del README.
cerca(2451545.0, Efemerides::diaJuliano(2000, 1, 1.5, 'gregoriano'), 1e-9, 'J2000');
igual(['anio' => 1582, 'mes' => 10, 'dia' => 5], Efemerides::convertirFecha(1582, 10, 15, 'gregoriano', 'juliano'), 'reforma de 1582');
igual('aries', Efemerides::signoDeLongitud(0.0)['signo'], 'signo de 0°');
igual('tauro', Efemerides::signoDeLongitud(30.0)['signo'], 'signo de 30°');
igual('aries', Efemerides::signoDeLongitud(360.0)['signo'], 'signo de 360°');
igual('piscis', Efemerides::signoDeLongitud(-0.5)['signo'], 'signo de -0,5°');
igual('nueva', Efemerides::faseLunar(100.0, 100.0)['fase'], 'fase nueva');
igual('llena', Efemerides::faseLunar(100.0, 280.0)['fase'], 'fase llena');
igual('menguante', Efemerides::faseLunar(0.0, 337.4)['fase'], 'fase menguante 337,4°');
igual('nueva', Efemerides::faseLunar(0.0, 337.6)['fase'], 'fase nueva 337,6°');
igual(-3000, Efemerides::anioAstronomico(3001, 'aC'), '3001 a. C.');
igual(['capricornio'], Efemerides::posicionesDeUnaFecha(1987, 1, 27, 'gregoriano', ['hora' => 14.5, 'zona' => -5])['signos']['luna'], 'luna de 1987-01-27 14:30 (UT-5)');

// Mercurio cruza el límite Capricornio–Acuario el 4 de enero de 1970 y retrocede ese mismo día: pasa por los dos signos.
igual(['capricornio', 'acuario'], Efemerides::posicionesDeUnaFecha(1970, 1, 4, 'gregoriano')['signos']['mercurio'], 'Mercurio el 4/1/1970');

// Casos de error.
lanza(fn () => Efemerides::validarFecha(1900, 2, 29, 'gregoriano'), '29/2/1900 gregoriano');
igual(true, Efemerides::validarFecha(1900, 2, 29, 'juliano') > 0, '29/2/1900 juliano existe');
lanza(fn () => Efemerides::validarFecha(2024, 4, 31, 'gregoriano'), '31 de abril');
lanza(fn () => Efemerides::validarFecha(-3001, 1, 1, 'gregoriano'), 'año -3001');
lanza(fn () => Efemerides::validarFecha(3001, 1, 1, 'juliano'), 'año 3001');
lanza(fn () => Efemerides::validarFecha(2000, 1, 1, 'maya'), 'calendario desconocido');
lanza(fn () => Efemerides::anioAstronomico(0, 'dC'), 'año 0 d. C.');
lanza(fn () => Efemerides::anioAstronomico(5, 'ac'), 'era en minúscula');
lanza(fn () => Efemerides::signoDeLongitud(10.0, 'ptolemaico'), 'sistema desconocido');
lanza(fn () => Efemerides::signoDeLongitud(10.0, 'sideral'), 'sideral sin jdUT');
lanza(fn () => Efemerides::signoDeLongitud(10.0, 'sideral', NAN), 'sideral con jdUT NaN');
lanza(fn () => Efemerides::signoDeLongitud(NAN), 'longitud NaN');
lanza(fn () => Efemerides::incertidumbre('pluton', 2451545.0), 'cuerpo desconocido');
lanza(fn () => Efemerides::incertidumbre('sol', NAN), 'incertidumbre con jd NaN');
lanza(fn () => Efemerides::deltaT(NAN), 'deltaT NaN');
lanza(fn () => Efemerides::deltaT(INF), 'deltaT infinito');
lanza(fn () => Efemerides::ayanamsa(NAN), 'ayanamsa NaN');
lanza(fn () => Efemerides::faseLunar(NAN, 0.0), 'fase con sol NaN');
lanza(fn () => Efemerides::faseLunar(0.0, INF), 'fase con luna infinita');
lanza(fn () => Efemerides::margenDeSigno(NAN), 'margen NaN');
lanza(fn () => Efemerides::fechaDeDiaJuliano(NAN, 'gregoriano'), 'fechaDeDiaJuliano NaN');
lanza(fn () => Efemerides::diaJuliano(2000, 13, 1.0, 'gregoriano'), 'diaJuliano con mes 13');
lanza(fn () => Efemerides::diaJuliano(2000, 0, 1.0, 'gregoriano'), 'diaJuliano con mes 0');
lanza(fn () => Efemerides::diaJuliano(2000, 1, NAN, 'gregoriano'), 'diaJuliano con día NaN');
lanza(fn () => Efemerides::posicionesDeUnaFecha(1731, 2, 1, 'juliano', ['anioDesdeMarzo' => 'no']), 'anioDesdeMarzo no booleano');
lanza(fn () => Efemerides::posicionesDeUnaFecha(1731, 2, 1, 'juliano', ['anioDesdeMarzo' => 1]), 'anioDesdeMarzo = 1');

// Un negativo diminuto no da 360 (grado 30, elongación 360): vuelve a 0.
igual('aries', Efemerides::signoDeLongitud(-1e-15)['signo'], 'signo de -1e-15°');
igual(0.0, Efemerides::signoDeLongitud(-1e-15)['grado'], 'grado de -1e-15°');
igual(0.0, Efemerides::faseLunar(0.0, -1e-15)['elongacion'], 'elongación de -1e-15°');
lanza(fn () => Efemerides::posicionesDeUnaFecha(1731, 2, 1, 'gregoriano', ['anioDesdeMarzo' => true]), 'anioDesdeMarzo con calendario gregoriano');
lanza(fn () => Efemerides::posicionesDeUnaFecha(3000, 2, 1, 'juliano', ['anioDesdeMarzo' => true]), 'anioDesdeMarzo que pasa del rango');
lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['hora' => 24]), 'hora 24');
lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['hora' => -1]), 'hora -1');
lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['zona' => 15]), 'zona 15');
lanza(fn () => Efemerides::posicionesDeUnaFecha(2024, 2, 1, 'gregoriano', ['sistema' => 'x']), 'sistema x');
lanza(fn () => Efemerides::longitudes(NAN), 'jd NaN');
lanza(fn () => Efemerides::longitudes(Efemerides::diaJuliano(-3001, 1, 1.0, 'juliano')), 'jd antes del rango');
lanza(fn () => Efemerides::longitudes(Efemerides::diaJuliano(3002, 1, 1.0, 'juliano')), 'jd después del rango');
/** @var mixed $anioComoTexto el tipo se rechaza en tiempo de ejecución (strict_types), no al analizar */
$anioComoTexto = '2000';
lanza(fn () => Efemerides::validarFecha($anioComoTexto, 1, 1, 'gregoriano'), 'año como texto (strict_types)');

if ($fallos) {
    fwrite(STDERR, count($fallos) . " de $comprobaciones comprobaciones fallaron:\n  " . implode("\n  ", array_slice($fallos, 0, 40)) . "\n");
    exit(1);
}
echo "OK: $comprobaciones comprobaciones (peor error contra Horizons: " . round($peor, 3) . "° del modelo, " . round($peorUT, 3) . "° de punta a punta).\n";
