<?php

declare(strict_types=1);

/** Las respuestas de datos/vectores.json, que calculó Python, y los casos que tienen que fallar. Lo carga ejecutar.php. */

use SignosZodiacales\Zodiaco;

$vectores = json_decode(file_get_contents(__DIR__ . '/../../datos/vectores.json'), true, 512, JSON_THROW_ON_ERROR);

// La versión de los datos.
igual($vectores['version'], Zodiaco::version(), 'version');
igual(1, preg_match('/^\d+\.\d+\.\d+$/', Zodiaco::version()), 'version con forma X.Y.Z');

// Los signos de cada día del año bisiesto, en los dos sistemas.
foreach ($vectores['signo_occidental'] as $sistema => $lista) {
    igual(366, count($lista), "signo_occidental/$sistema: días");
    foreach ($lista as [$mesDia, $id]) {
        igual($id, Zodiaco::signoOccidental(dia($mesDia), $sistema)['id'], "signo_occidental $sistema $mesDia");
    }
}

foreach ($vectores['cuspide'] as [$mesDia, $esperado]) {
    igual($esperado, ids(Zodiaco::cuspide(dia($mesDia))), "cuspide $mesDia");
    igual($esperado !== null, Zodiaco::esCuspide(dia($mesDia)), "es_cuspide $mesDia");
}

foreach ($vectores['animal_chino'] as [$anio, $id, $hanzi, $elemento, $polaridad]) {
    $a = Zodiaco::animalChino($anio);
    igual([$id, $hanzi, $elemento, $polaridad], [$a['signo']['id'], $a['tronco']['hanzi'], $a['elemento_del_anio'], $a['polaridad']], "animal_chino $anio");
}

// Las fechas alrededor de cada Año Nuevo lunar (el día antes y el día).
foreach ($vectores['animal_chino_de_fecha'] as [$fecha, $anioLunar]) {
    igual($anioLunar, Zodiaco::animalChinoDeFecha(utc($fecha))['anio_lunar'], "animal_chino_de_fecha $fecha");
}

// Instantes con huso: se pasan a la hora de China.
foreach ($vectores['animal_chino_de_instante'] as [$texto, $anioLunar, $id]) {
    $a = Zodiaco::animalChinoDeInstante(new DateTimeImmutable($texto));
    igual([$anioLunar, $id], [$a['anio_lunar'], $a['signo']['id']], "animal_chino_de_instante $texto");
}

foreach ($vectores['nombre_del_anio'] as $idioma => $nombres) {
    foreach ($nombres as $n => $esperado) {
        igual($esperado, Zodiaco::nombreDelAnio(2020 + $n, $idioma), "nombre_del_anio $idioma " . (2020 + $n));
    }
}

foreach ($vectores['compatibilidad'] as [$a, $b, $relaciones, $afinidad]) {
    igual(['relaciones' => $relaciones, 'afinidad' => $afinidad], Zodiaco::compatibilidad($a, $b), "compatibilidad $a $b");
}

foreach ($vectores['decanato'] as $sistema => $lista) {
    foreach ($lista as [$mesDia, $id, $numero, $regente, $signoRegente]) {
        $d = Zodiaco::decanato(dia($mesDia), $sistema);
        igual([$id, $numero, $regente, $signoRegente], [$d['signo']['id'], $d['numero'], $d['regente'], $d['signo_regente']['id']], "decanato $sistema $mesDia");
    }
}

foreach ($vectores['regentes_de_decanatos'] as $id => $regentes) {
    igual($regentes, Zodiaco::regentesDeDecanatos($id), "regentes_de_decanatos $id");
}

$occidentales = array_column(array_filter(Zodiaco::cargarDatos()['signos'], fn (array $s): bool => $s['tipo'] === 'occidental'), null, 'id');
foreach ($vectores['tramos_de_decanatos'] as $sistema => $porSigno) {
    foreach ($porSigno as $id => $tramos) {
        igual($tramos, Zodiaco::tramosDeDecanatos($occidentales[$id], $sistema), "tramos_de_decanatos $sistema $id");
    }
}

foreach ($vectores['anios_del_animal'] as $id => $anios) {
    igual($anios, Zodiaco::aniosDelAnimal($id, 1900, 2099), "anios_del_animal $id");
}

foreach ($vectores['revision'] as $idioma => $estado) {
    igual($estado, Zodiaco::revision($idioma), "revision $idioma");
}

// Los 72 ángeles y los 72 demonios: el de cada día del año bisiesto, con su coro y su tramo.
igual(366, count($vectores['espiritu_de_fecha']), 'espiritu_de_fecha: días');
foreach ($vectores['espiritu_de_fecha'] as [$mesDia, $numero, $idAngel, $coro, $idDemonio, $tramo]) {
    $a = Zodiaco::angelDeFecha(dia($mesDia));
    $d = Zodiaco::demonioDeFecha(dia($mesDia));
    igual([$numero, $idAngel, $coro, $tramo], [$a['angel']['numero'], $a['angel']['id'], $a['coro'], $a['tramo']], "angel_de_fecha $mesDia");
    igual([$numero, $idDemonio, $tramo], [$d['demonio']['numero'], $d['demonio']['id'], $d['tramo']], "demonio_de_fecha $mesDia");
}

foreach ($vectores['tramos_de_espiritus'] as $id => $tramos) {
    igual($tramos, Zodiaco::tramosDeEspiritus($id), "tramos_de_espiritus $id");
}

// Las cualidades: las muestras de cada idioma, las 144 en español y la huella de las 144 de cada idioma.
foreach ($vectores['cualidades_de'] as $idioma => $filas) {
    foreach ($filas as [$tipo, $numero, $texto]) {
        igual($texto, Zodiaco::cualidadesDe($tipo, $numero, $idioma), "cualidades_de $tipo $numero $idioma");
    }
}
foreach ($vectores['cualidades_de_sha256'] as $idioma => $huella) {
    $frases = [];
    foreach (Zodiaco::TIPOS_DE_ESPIRITU as $tipo) {
        for ($n = 1; $n <= 72; $n++) {
            $frases[] = Zodiaco::cualidadesDe($tipo, $n, $idioma);
        }
    }
    igual($huella, hash('sha256', implode("\n", $frases)), "cualidades_de (las 144) $idioma");
}

// Los árboles: el mes celta y el árbol del horóscopo de cada día del año bisiesto.
igual(366, count($vectores['arbol_celta']), 'arbol_celta: días');
foreach ($vectores['arbol_celta'] as [$mesDia, $esperado]) {
    $c = Zodiaco::arbolCelta(dia($mesDia));
    igual($esperado, $c === null ? null : [$c['mes']['id'], $c['arbol']['id']], "arbol_celta $mesDia");
}
foreach ($vectores['arbol_de_fecha'] as [$mesDia, $idArbol, $tramo]) {
    $h = Zodiaco::arbolDeFecha(dia($mesDia));
    igual([$idArbol, $tramo], [$h['arbol']['id'], $h['tramo']], "arbol_de_fecha $mesDia");
}

// La Luna: el nakshatra de 300 instantes entre 1900 y 2099 y su longitud sideral (las dos lenguas calculan en coma flotante,
// por eso la longitud se compara con una tolerancia de una millonésima de grado y el número, exacto).
foreach ($vectores['nakshatra_de_instante'] as [$texto, $numero, $longitud]) {
    $n = Zodiaco::nakshatraDeInstante(new DateTimeImmutable($texto));
    igual($numero, $n['nakshatra']['numero'], "nakshatra_de_instante $texto");
    $comprobaciones++;
    if (abs($n['longitud_sideral'] - $longitud) > 1e-5) {
        $fallos[] = "nakshatra_de_instante $texto: longitud " . $n['longitud_sideral'] . ", esperada $longitud";
    }
}

// Los rasgos: las muestras de cada idioma, los 61 en español y la huella de los 61 de cada idioma.
foreach ($vectores['rasgos_de'] as $idioma => $filas) {
    foreach ($filas as [$sistema, $clave, $texto]) {
        igual($texto, Zodiaco::rasgosDe($sistema, $clave, $idioma), "rasgos_de $sistema $clave $idioma");
    }
}
$claves = $vectores['claves_de_arboles']; // las 61, tal como las enumera generar.py: el port no las reconstruye
igual(13 + 21 + 27, count($claves), 'claves_de_arboles: son 61');
foreach ($vectores['rasgos_de_sha256'] as $idioma => $huella) {
    $frases = array_map(fn (array $k): string => Zodiaco::rasgosDe($k[0], $k[1], $idioma), $claves);
    igual($huella, hash('sha256', implode("\n", $frases)), "rasgos_de (los 61) $idioma");
}

// La numerología: el camino de vida de 1 377 fechas, el año personal, la reducción y los rasgos de los 12 números.
foreach ($vectores['camino_de_vida'] as [$fecha, $esperado]) {
    igual($esperado, Zodiaco::caminoDeVida(utc($fecha)), "camino_de_vida $fecha");
}
foreach ($vectores['anio_personal'] as [$fecha, $anio, $esperado]) {
    igual($esperado, Zodiaco::anioPersonal(utc($fecha), $anio), "anio_personal $fecha $anio");
}
foreach ($vectores['reducir_numero'] as [$n, $conMaestros, $sinMaestros]) {
    igual([$conMaestros, $sinMaestros], [Zodiaco::reducirNumero($n), Zodiaco::reducirNumero($n, false)], "reducir_numero $n");
}
foreach ($vectores['rasgos_de_numero'] as $idioma => $filas) {
    foreach ($filas as [$numero, $texto]) {
        igual($texto, Zodiaco::rasgosDeNumero($numero, $idioma), "rasgos_de_numero $numero $idioma");
    }
}

// La búsqueda de ángeles y demonios por nombre o por alias.
foreach ($vectores['espiritu_por_nombre'] as [$consulta, $tipo, $numero]) {
    $r = Zodiaco::espirituPorNombre($consulta);
    igual([$tipo, $numero], $r === null ? [null, null] : [$r['tipo'], $r['entrada']['numero']], 'espiritu_por_nombre: ' . json_encode($consulta, JSON_UNESCAPED_UNICODE));
}

// Los casos que tienen que fallar, los mismos que prueba Python.
$conFecha = ['signo_occidental', 'cuspide', 'animal_chino_de_fecha', 'angel_de_fecha', 'demonio_de_fecha', 'arbol_celta', 'arbol_de_fecha', 'camino_de_vida', 'anio_personal'];
foreach ($vectores['errores'] as $caso) {
    $args = $caso['args'];
    if (in_array($caso['funcion'], $conFecha, true)) {
        $args[0] = utc($args[0]);
    }
    $metodo = lcfirst(str_replace('_', '', ucwords($caso['funcion'], '_')));
    lanza(fn () => Zodiaco::$metodo(...$args), 'error esperado en ' . json_encode($caso, JSON_UNESCAPED_UNICODE));
}
