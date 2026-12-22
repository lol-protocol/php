<?php

declare(strict_types=1);

// Muertes en Londres y tasas de Inglaterra, contra los vectores. Lo incluye ejecutar.php: comparte con él $m, $vectores y las funciones de apoyo.php.

// Muertes en Londres y su exceso.
foreach ($vectores['londres'] as [$anio, $totales, $viruela, $exceso]) {
    $obtenido = $m->muertesLondres($anio);
    igual($totales, $obtenido['totales'] ?? null, "londres $anio totales");
    igual($viruela, $obtenido['viruela'] ?? null, "londres $anio viruela");
    casiIgual($exceso, $m->excesoDeMuertesLondres($anio), "londres $anio exceso");
}

// Tasas de Inglaterra y años de mortalidad anormal.
foreach ($vectores['inglaterra']['puntos'] as [$anio, $tasas, $exceso]) {
    $obtenidas = $m->tasasInglaterra($anio);
    casiIgual($tasas['natalidad'] ?? null, $obtenidas['natalidad'] ?? null, "inglaterra $anio natalidad");
    casiIgual($tasas['mortalidad'] ?? null, $obtenidas['mortalidad'] ?? null, "inglaterra $anio mortalidad");
    casiIgual($exceso, $m->excesoDeMortalidadInglaterra($anio), "inglaterra $anio exceso");
}
foreach (['anormales' => 1.15, 'anormales_1_3' => 1.3] as $clave => $umbral) {
    $esperados = $vectores['inglaterra'][$clave];
    $obtenidos = $m->aniosDeMortalidadAnormalInglaterra($umbral);
    igual(count($esperados), count($obtenidos), "inglaterra $clave: cuántos");
    foreach ($esperados as $i => $e) {
        igual($e['anio'], $obtenidos[$i]['anio'] ?? null, "inglaterra $clave año $i");
        casiIgual($e['exceso'], $obtenidos[$i]['exceso'] ?? null, "inglaterra $clave exceso $i");
    }
}
