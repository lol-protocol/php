<?php

declare(strict_types=1);

use SistemaNuevo\Alertas\AlmacenAlertas;
use SistemaNuevo\Datos\AlmacenConfiguracion;
use SistemaNuevo\Datos\AlmacenKpis;

/**
 * Sobre valores exactos (no invariantes): los datos semilla son deterministas
 * (semilla fija en generar-datos-semilla.php), pero igual se testean
 * invariantes en vez de números pelados -- así esta prueba no se rompe si el
 * generador cambia sin que AlmacenKpis tenga ningún bug.
 */
$kpis = (new AlmacenKpis($pdo))->resumen();

assert_verdadero($kpis['total_users'] > 0, 'kpis: total_users positivo con los datos semilla cargados');
assert_verdadero($kpis['total_actions'] > 0, 'kpis: total_actions positivo con los datos semilla cargados');
assert_verdadero($kpis['total_spend_usd'] >= 0, 'kpis: total_spend_usd nunca negativo');
assert_verdadero($kpis['active_alerts_users'] >= 0, 'kpis: active_alerts_users nunca negativo');

assert_verdadero(count($kpis['top_action_types']) > 0, 'kpis: top_action_types no viene vacío');
$primero = $kpis['top_action_types'][0];
assert_verdadero(isset($primero['type'], $primero['count']), 'kpis: cada entrada de top_action_types trae type y count');

for ($i = 1; $i < count($kpis['top_action_types']); $i++) {
    assert_verdadero(
        $kpis['top_action_types'][$i - 1]['count'] >= $kpis['top_action_types'][$i]['count'],
        'kpis: top_action_types viene ordenado de mayor a menor'
    );
}

assert_verdadero(count($kpis['top_countries']) > 0, 'kpis: top_countries no viene vacío');

// Dos entradas empatadas en count no deben depender del plan que elija el
// optimizador para el ORDER BY: el desempate es por la clave de agrupación
// (tipo/país), así que entre empatadas debe quedar en orden alfabético.
for ($i = 1; $i < count($kpis['top_action_types']); $i++) {
    if ($kpis['top_action_types'][$i - 1]['count'] === $kpis['top_action_types'][$i]['count']) {
        assert_verdadero(
            $kpis['top_action_types'][$i - 1]['type'] < $kpis['top_action_types'][$i]['type'],
            'kpis: top_action_types empatados en count se ordenan alfabéticamente por tipo'
        );
    }
}
for ($i = 1; $i < count($kpis['top_countries']); $i++) {
    if ($kpis['top_countries'][$i - 1]['count'] === $kpis['top_countries'][$i]['count']) {
        assert_verdadero(
            $kpis['top_countries'][$i - 1]['country'] < $kpis['top_countries'][$i]['country'],
            'kpis: top_countries empatados en count se ordenan alfabéticamente por país'
        );
    }
}

// active_alerts_users cuenta directo con SQL (ver AlmacenKpis::usuariosConAlertaActiva)
// en vez de pasar por AlmacenAlertas -- confirma que ambos caminos dan el mismo número.
$config = new AlmacenConfiguracion($pdo);
$alertasStore = new AlmacenAlertas($pdo);
$referencia = 0;
if ($config->esAlertaHabilitada('ip_pais')) {
    $referencia += $alertasStore->ipMismatches()['total_users_affected'];
}
if ($config->esAlertaHabilitada('cambio_pais')) {
    $referencia += $alertasStore->cambiosPaisImposibles($config->obtenerUmbral())['total_users_affected'];
}
assert_igual($referencia, $kpis['active_alerts_users'], 'kpis: el conteo optimizado de active_alerts_users coincide con sumar total_users_affected de AlmacenAlertas');
