<?php

declare(strict_types=1);

require_once __DIR__ . '/../servidor-php/codigo/cargador.php';
use SistemaNuevo\Datos\ConexionBd;

/**
 * Corre las pruebas de integración (pruebas/php-integracion/*-test.php) contra
 * PostgreSQL real -- a diferencia de ejecutar-php.php (puro, sin BD), estas
 * prueban los Almacen*.php que son wrappers delgados sobre SQL.
 * Requiere PostgreSQL arriba con los datos semilla ya cargados.
 * Uso: php pruebas/ejecutar-integracion.php
 */

require __DIR__ . '/marco-pruebas.php';
require __DIR__ . '/ayudantes-integracion.php';
require __DIR__ . '/../servidor-php/codigo/autenticacion.php';

$pdo = ConexionBd::obtener();

foreach (glob(__DIR__ . '/php-integracion/*-test.php') as $archivo) {
    require $archivo;
}

exit(pruebas_resumen());
