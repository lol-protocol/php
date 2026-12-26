<?php

declare(strict_types=1);

require_once __DIR__ . '/../servidor-php/codigo/cargador.php';
use SistemaNuevo\Datos\ConexionBd;

/**
 * Siembra la base solo si todavía no está sembrada (criterio en generador/base-sembrada.php).
 * Es lo que corre ejecutar.sh en cada arranque. generar-datos-semilla.php, en cambio, recrea
 * todo desde cero y por eso borra también lo que el usuario guardó desde el panel.
 *
 * Si sembrar borraría notas, filtros o configuración ya guardados, no hace nada y sale con 1.
 *
 * Uso: php sembrar-si-falta.php
 */
require __DIR__ . '/generador/base-sembrada.php';

try {
    $sembrar = hay_que_sembrar(ConexionBd::obtener(), __DIR__);
} catch (RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
if ($sembrar) {
    require __DIR__ . '/generar-datos-semilla.php';
}
