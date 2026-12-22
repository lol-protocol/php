<?php

declare(strict_types=1);

// Esperanza de vida y supervivencia, contra los vectores. Lo incluye ejecutar.php: comparte con él $m, $vectores y las funciones de apoyo.php.

// Esperanza de vida y supervivencia: cifras y también los «no hay dato».
igual(true, count($vectores['esperanza']) > 900, 'vectores: esperanza');
$conDato = 0;
foreach ($vectores['esperanza'] as [$codigo, $anio, $edad, $sexo, $esperanza, $supervivencia, $banda]) {
    casiIgual($esperanza, $m->esperanzaRestante($codigo, $anio, $edad, $sexo), "esperanza $codigo $anio edad $edad $sexo");
    casiIgual($supervivencia, $m->supervivencia($codigo, $anio, $edad, $sexo), "supervivencia $codigo $anio edad $edad $sexo");
    $obtenida = $m->bandaEsperanza($codigo, $anio, $edad, $sexo);
    casiIgual($banda[0] ?? null, $obtenida[0] ?? null, "banda baja $codigo $anio edad $edad $sexo");
    casiIgual($banda[1] ?? null, $obtenida[1] ?? null, "banda alta $codigo $anio edad $edad $sexo");
    $conDato += $esperanza === null ? 0 : 1;
}
igual(true, $conDato > 200, 'vectores: hay bastantes casos con dato (no solo null)');
