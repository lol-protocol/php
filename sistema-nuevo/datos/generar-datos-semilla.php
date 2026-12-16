<?php

declare(strict_types=1);

require_once __DIR__ . '/../servidor-php/codigo/cargador.php';

/**
 * Genera los datos semilla del backoffice en dos etapas: arma logs de acciones
 * "crudos" (formatos inconsistentes a propósito) y los sanea al esquema canónico
 * que usa el resto del sistema. La lógica vive modularizada en generador/*.php.
 *
 * Uso: php generar-datos-semilla.php
 * OJO: recrea la base desde cero -- hace DROP de TODAS las tablas, también notas, filtros
 * guardados y config de alertas. Para sembrar solo si falta: php sembrar-si-falta.php.
 */
require __DIR__ . '/generador/generar-usuarios.php';
require __DIR__ . '/generador/generar-acciones-crudas.php';
require __DIR__ . '/generador/sanear-acciones.php';
require __DIR__ . '/generador/escribir-archivos.php';
require __DIR__ . '/generador/cargar-postgres.php';
require __DIR__ . '/generador/validar-catalogos.php';

mt_srand(20260903); // semilla fija: datos reproducibles entre corridas
$ahora = strtotime('2026-09-03T12:00:00+00:00'); // ancla fija, no time(): reproducible byte a byte

$catalogoPaises = require __DIR__ . '/generador/catalogo-paises.php';
$catalogoMonedas = require __DIR__ . '/generador/catalogo-monedas.php';
$catalogoRed = require __DIR__ . '/generador/catalogo-red.php';
$nombres = require __DIR__ . '/generador/nombres.php';
$nombresNativos = require __DIR__ . '/generador/nombres-nativos.php';
$tiposAccionData = require __DIR__ . '/generador/tipos-accion.php';
$comentarios = require __DIR__ . '/generador/comentarios.php';
validar_catalogos($catalogoPaises, $catalogoMonedas, $catalogoRed);

$allCountries = array_keys($catalogoPaises['countryNames']);

// Factor de "nivel de precio" determinístico por país (~0.7 - 1.6).
$countryPriceFactor = [];
foreach ($allCountries as $c) {
    $countryPriceFactor[$c] = 0.7 + ((crc32($c) % 100) / 100) * 0.9;
}

$users = generar_usuarios(60, $allCountries, $nombres, $nombresNativos);
$usersById = array_column($users, null, 'id');

$crudas = generar_acciones_crudas(
    $users,
    $tiposAccionData['tiposAccion'],
    [
        'tiposConMonto' => $tiposAccionData['tiposConMonto'],
        'comentarios' => $comentarios,
        'apiEndpoints' => $tiposAccionData['apiEndpoints'],
        'httpStatusPool' => $tiposAccionData['httpStatusPool'],
    ],
    $catalogoMonedas['currencyByCountry'],
    $catalogoMonedas['rateToUsd'],
    $countryPriceFactor,
    $allCountries,
    $catalogoRed['proveedoresIsp'],
    $ahora
);

$saneado = sanear_acciones(
    $crudas, $usersById, $catalogoMonedas['currencyByCountry'], $catalogoMonedas['rateToUsd'],
    $tiposAccionData['tiposAccion'], $catalogoRed['offsetPorPais']
);
$acciones = $saneado['acciones'];

// PostgreSQL es la fuente de datos del backend en vivo (ver AlmacenDatos.php);
// los JSON de abajo quedan como artefacto legible + lo que consume el CSV para Java.
cargar_en_postgres(
    $users, $acciones, $catalogoPaises['countryNames'], $catalogoMonedas['currencyByCountry'],
    $catalogoMonedas['rateToUsd'], $catalogoRed['offsetPorPais'], $catalogoPaises['presets'],
    $tiposAccionData['tiposAccion']
);

// Los archivos se escriben DESPUÉS de cargar: si la carga falla, el CSV que lee Java y los JSON siguen siendo
// los de la base anterior (que la transacción dejó intacta), en vez de quedar nuevos con la base vieja.
$semilla = __DIR__ . '/semilla';
$catalogos = __DIR__ . '/catalogos';
escribir_json($semilla . '/usuarios.json', $users);
escribir_json($semilla . '/acciones-crudas.json', $crudas);
escribir_json($semilla . '/acciones.json', $acciones);
escribir_json($catalogos . '/grupos-de-paises.json', [
    'presets' => array_map(
        fn ($key) => [
            'key' => $key,
            'label' => $catalogoPaises['presets'][$key]['label'],
            'countries' => $catalogoPaises['presets'][$key]['countries'],
        ],
        array_keys($catalogoPaises['presets'])
    ),
    'countries' => $catalogoPaises['countryNames'],
]);
escribir_json($catalogos . '/monedas.json', [
    'currency_by_country' => $catalogoMonedas['currencyByCountry'],
    'rate_per_usd' => $catalogoMonedas['rateToUsd'],
]);
escribir_csv_acciones($semilla . '/acciones-planas.csv', $acciones, $usersById);

fwrite(STDERR, sprintf(
    "Generados %d usuarios, %d acciones crudas -> %d saneadas, %d descartadas por datos inválidos. Cargado en PostgreSQL.\n",
    count($users), count($crudas), count($acciones), $saneado['descartadas']
));
