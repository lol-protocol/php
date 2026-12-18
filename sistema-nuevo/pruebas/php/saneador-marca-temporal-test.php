<?php

declare(strict_types=1);

use SistemaNuevo\Saneador\MarcaTemporal;

// saneador_marca_temporal: normaliza distintos formatos crudos al canónico Y-m-d H:i:s.
$anclaTexto = '2026-09-03 12:00:00';
$anclaEpoch = gmmktime(12, 0, 0, 9, 3, 2026);

assert_igual($anclaTexto, MarcaTemporal::normalizar('2026-09-03T12:00:00Z'), 'marca_temporal: formato con T/Z');
assert_igual($anclaTexto, MarcaTemporal::normalizar('2026-09-03T12:00:00+00:00'), 'marca_temporal: formato ATOM');
assert_igual($anclaTexto, MarcaTemporal::normalizar($anclaTexto), 'marca_temporal: ya viene en formato canónico');
assert_igual($anclaTexto, MarcaTemporal::normalizar($anclaEpoch), 'marca_temporal: epoch en segundos');
assert_igual($anclaTexto, MarcaTemporal::normalizar($anclaEpoch * 1000), 'marca_temporal: epoch en milisegundos (heurística > 10 mil millones)');
assert_igual($anclaTexto, MarcaTemporal::normalizar('2026-09-03T12:00:00.123Z'), 'marca_temporal: ISO con milisegundos (Date.toISOString de JavaScript)');
assert_igual($anclaTexto, MarcaTemporal::normalizar('2026-09-03T14:00:00.500+02:00'), 'marca_temporal: ISO con milisegundos y huso');
foreach (['2026-02-30 10:00:00', '2026-13-01 10:00:00', '2026-09-03 25:00:00', '2026-09-03 12:61:00', '0000-00-00 00:00:00', '2026-09-31T12:00:00Z'] as $imposible) {
    assert_igual(null, MarcaTemporal::normalizar($imposible), "marca_temporal: la fecha imposible «$imposible» se rechaza, no se desborda a otro día");
}
assert_igual('2024-02-29 10:00:00', MarcaTemporal::normalizar('2024-02-29 10:00:00'), 'marca_temporal: el 29 de febrero de un año bisiesto es válido');
assert_igual(null, MarcaTemporal::normalizar('no es una fecha'), 'marca_temporal: texto no reconocible -> null');
assert_igual(null, MarcaTemporal::normalizar(''), 'marca_temporal: string vacío -> null');
assert_igual(null, MarcaTemporal::normalizar(null), 'marca_temporal: null -> null');

// saneador_duracion_ms: positiva y como máximo 1 hora (3_600_000 ms).
assert_igual(1500, MarcaTemporal::duracionMs('1500'), 'duracion_ms: acepta numérico como string');
assert_igual(null, MarcaTemporal::duracionMs(-100), 'duracion_ms: negativa -> null');
assert_igual(null, MarcaTemporal::duracionMs(0), 'duracion_ms: cero -> null');
assert_igual(null, MarcaTemporal::duracionMs(3_600_001), 'duracion_ms: más de 1 hora -> null');
assert_igual(3_600_000, MarcaTemporal::duracionMs(3_600_000), 'duracion_ms: exactamente 1 hora es válida');
