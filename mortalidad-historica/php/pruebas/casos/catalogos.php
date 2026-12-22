<?php

declare(strict_types=1);

// Causas de defunción y epidemias, contra los vectores. Lo incluye ejecutar.php: comparte con él $m, $vectores y las funciones de apoyo.php.

// Causas de defunción: cada término como está, en mayúsculas y unos casos con tildes, ß y vocales árabes.
igual(true, count($vectores['causa_moderna']) > 200, 'vectores: causa_moderna cubre todo el glosario');
foreach ($vectores['causa_moderna'] as [$termino, $idioma, $esperado]) {
    $obtenido = array_map(fn (array $r): array => [$r['causa_id'], $r['confianza'], $r['cie10']], $m->causaModerna($termino, $idioma));
    igual($esperado, $obtenido, "causa_moderna «{$termino}» ($idioma)");
}

// Epidemias por año, región y país.
igual(true, count($vectores['epidemias_en']) > 400, 'vectores: epidemias_en');
foreach ($vectores['epidemias_en'] as [$anio, $region, $pais, $ids]) {
    $obtenido = array_map(fn (array $e): string => $e['id'], $m->epidemiasEn($anio, $region, $pais));
    igual($ids, $obtenido, 'epidemias_en ' . json_encode([$anio, $region, $pais], JSON_UNESCAPED_UNICODE));
}

foreach ($vectores['region_de'] as [$codigo, $region]) {
    igual($region, $m->regionDe($codigo), "region_de $codigo");
}

foreach ($vectores['hitos_de'] as [$codigo, $esperado]) {
    igual($esperado, array_map(fn (array $h): array => [$h['tipo'], (int) $h['desde']], $m->hitosDe($codigo)), "hitos_de $codigo");
}
