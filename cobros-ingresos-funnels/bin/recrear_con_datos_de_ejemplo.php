<?php

declare(strict_types=1);

/**
 * SOLO DESARROLLO: borra toda la base, la reconstruye con las migraciones y
 * carga datos de ejemplo reproducibles. El catalogo de paises y monedas no es
 * un dato de ejemplo: lo trae la migracion 005, igual que en produccion.
 * Uso: APP_ENV=dev php bin/recrear_con_datos_de_ejemplo.php
 * Variables de conexion: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD.
 *
 * Para crear o actualizar el esquema de una base con datos reales, sin
 * tocarlos, esta bin/migrar.php.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Nucleo\Argumentos;
use App\Nucleo\Config;
use App\Nucleo\Database;
use App\Desarrollo\AnulacionesDeEjemplo;
use App\Desarrollo\ClientesDeEjemplo;
use App\Desarrollo\CobrosDeEjemplo;
use App\Desarrollo\FilasDeEjemplo;
use App\Nucleo\Migrador;

Argumentos::oSalir(<<<'TEXTO'
Uso:
  php bin/recrear_con_datos_de_ejemplo.php           BORRA toda la base y la regenera con datos de ejemplo (solo APP_ENV=dev)
  php bin/recrear_con_datos_de_ejemplo.php --ayuda
TEXTO);

// Borra todo lo que haya en la base: que no pueda correr por accidente contra
// produccion por haberse olvidado de una variable.
if (!Config::esDesarrollo()) {
    fwrite(STDERR, "recrear_con_datos_de_ejemplo.php borra TODA la base y la regenera con datos de ejemplo: solo corre con APP_ENV=dev.\n"
        . "Para crear o actualizar el esquema sin tocar datos: php bin/migrar.php\n");
    exit(1);
}

// Todo el azar del seed sale de mt_rand() y sus derivados (array_rand, shuffle):
// mt_srand() los hace repetibles, asi que la misma fecha da siempre los mismos
// clientes, boletas y pagos. random_int() y random_bytes() no se pueden sembrar
// y romperian eso sin avisar (lo vigila tests/Unit/SeedReproducibleTest.php).
mt_srand(2024);

$pdo = Database::connection();

// Todas las tablas del esquema, incluida la de control de migraciones, asi
// las migraciones vuelven a correr desde la 001 sobre una base vacia. Las
// vistas caen con el CASCADE de las tablas de las que dependen.
foreach ($pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")->fetchAll(PDO::FETCH_COLUMN) as $tabla) {
    $pdo->exec('DROP TABLE IF EXISTS "' . str_replace('"', '""', (string) $tabla) . '" CASCADE');
}
(new Migrador())->aplicar();

$hoy = new DateTimeImmutable('today');
$datos = require __DIR__ . '/../datos/estaticos/datos-de-ejemplo.php';
$filas = new FilasDeEjemplo($pdo);

$pdo->beginTransaction();
$clientes = (new ClientesDeEjemplo($pdo, $filas, $datos, $hoy))->generar();
$cobros = (new CobrosDeEjemplo($pdo, $filas, $datos, $hoy))->generar($clientes);
(new AnulacionesDeEjemplo($pdo, $filas, $hoy))->generar($cobros['boletas'], $cobros['boletaDelPago']);
$pdo->commit();

$contar = static fn (string $deDonde): int => (int) $pdo->query("SELECT COUNT(*) FROM {$deDonde}")->fetchColumn();

echo "Seed completado:\n";
echo "  paises:          {$contar('paises')}\n";
echo "  monedas:         {$contar('monedas')}\n";
echo "  clientes:        {$contar('clientes')}\n";
echo "  usuarios_funnel: {$contar('usuarios_funnel')}\n";
echo "  boletas:         {$contar('boletas')} ({$contar('boletas WHERE anulada')} anuladas)\n";
echo "  pagos:           {$contar('pagos')} ({$contar('pagos WHERE anulada')} anulados)\n";
echo "  notas de crédito: {$contar('notas_credito')}\n";
