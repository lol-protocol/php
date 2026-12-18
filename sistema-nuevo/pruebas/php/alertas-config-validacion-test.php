<?php

declare(strict_types=1);

require_once __DIR__ . '/../../servidor-php/codigo/cargador.php';
use SistemaNuevo\Api\AlertasConfigValidacion;

// POST /api/alerts-config: un tipo equivocado guardaba otra cosa o daba un aviso de PHP; ahora es un 400 con código.
$bien = AlertasConfigValidacion::validar(['alertas' => ['ip_pais' => false, 'cambio_pais' => true], 'umbral' => 70]);
assert_igual(['alertas' => ['ip_pais' => false, 'cambio_pais' => true], 'umbral' => 70], $bien['valores'], 'alertas-config: un cuerpo válido se acepta');

assert_igual(['alertas' => [], 'umbral' => null], AlertasConfigValidacion::validar([])['valores'], 'alertas-config: sin nada que guardar es válido (no toca nada)');
assert_igual(null, AlertasConfigValidacion::validar(['umbral' => null])['valores']['umbral'], 'alertas-config: umbral null (parseInt vacío de la interfaz) no se guarda');
assert_igual(['ip_pais' => true], AlertasConfigValidacion::validar(['alertas' => ['ip_pais' => true, 'inventada' => true, 'x' => 'no importa']])['valores']['alertas'], 'alertas-config: un tipo que no existe se ignora, como antes');
assert_igual(100, AlertasConfigValidacion::validar(['umbral' => 500])['valores']['umbral'], 'alertas-config: un umbral sobre 100 se acota a 100');
assert_igual(0, AlertasConfigValidacion::validar(['umbral' => -5])['valores']['umbral'], 'alertas-config: un umbral negativo se acota a 0');
assert_igual(0, AlertasConfigValidacion::validar(['umbral' => 0])['valores']['umbral'], 'alertas-config: el umbral 0 es válido (no se lee como vacío)');
assert_igual(30, AlertasConfigValidacion::validar(['umbral' => '30'])['valores']['umbral'], 'alertas-config: un umbral como texto numérico se acepta');

foreach ([
    ['alertas' => 'x', 'alertas_invalidas', 'alertas como texto (daba un aviso de PHP)'],
    ['alertas' => 5, 'alertas_invalidas', 'alertas como número'],
    ['alertas' => ['ip_pais' => 'false'], 'alertas_invalidas', '"false" como texto (valía true)'],
    ['alertas' => ['cambio_pais' => 1], 'alertas_invalidas', '1 en vez de true'],
    ['alertas' => ['ip_pais' => null], 'alertas_invalidas', 'null en vez de true o false'],
    ['umbral' => [1, 2], 'umbral_invalido', 'umbral como arreglo (valía 1 con (int))'],
    ['umbral' => [], 'umbral_invalido', 'umbral como arreglo vacío (valía 0)'],
    ['umbral' => 'abc', 'umbral_invalido', 'umbral que no es número (valía 0)'],
    ['umbral' => 12.5, 'umbral_invalido', 'umbral decimal'],
    ['umbral' => true, 'umbral_invalido', 'umbral booleano (valía 1)'],
] as $caso) {
    $descripcion = array_pop($caso);
    $codigo = array_pop($caso);
    $resultado = AlertasConfigValidacion::validar($caso);
    assert_igual($codigo, $resultado['fallo'][0] ?? null, "alertas-config: $descripcion se rechaza con $codigo");
}
