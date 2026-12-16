<?php

declare(strict_types=1);

require_once __DIR__ . '/../../servidor-php/codigo/cargador.php';
use SistemaNuevo\Datos\ConexionBd;
require_once __DIR__ . '/cargar-postgres-catalogos.php';
require_once __DIR__ . '/cargar-postgres-nucleo.php';

/**
 * Recrea el esquema (esquema.sql + esquema-nucleo.sql, ambos con DROP/CREATE)
 * y carga en PostgreSQL los mismos datos que se escribieron a JSON/CSV. Se
 * corre una sola vez al final de generar-datos-semilla.php; el backend en
 * vivo (AlmacenDatos.php) después solo lee de acá, ya no de los JSON.
 *
 * Destructivo: los DROP alcanzan también a lo que el usuario guarda desde el panel (notas,
 * filtros guardados, config de alertas). Quien arranca el sistema no debería llegar acá
 * sin querer: ver base-sembrada.php / sembrar-si-falta.php.
 */
function cargar_en_postgres(
    array $users,
    array $acciones,
    array $countryNames,
    array $currencyByCountry,
    array $rateToUsd,
    array $offsetPorPais,
    array $presets,
    array $tiposAccion
): void {
    $pdo = ConexionBd::obtener();
    $dataDir = __DIR__ . '/..';

    // El DROP/CREATE va DENTRO de la transacción (PostgreSQL tiene DDL transaccional): si la carga falla,
    // vuelven las tablas de antes y no queda la base vacía con las notas ya borradas.
    $pdo->beginTransaction();
    try {
        $pdo->exec((string) file_get_contents($dataDir . '/esquemas/esquema.sql'));
        $pdo->exec((string) file_get_contents($dataDir . '/esquemas/esquema-nucleo.sql'));
        cargar_monedas($pdo, $rateToUsd);
        cargar_paises($pdo, $countryNames, $currencyByCountry, $offsetPorPais);
        cargar_grupos($pdo, $presets);
        cargar_tipos_accion($pdo, $tiposAccion);
        cargar_usuarios($pdo, $users);
        cargar_administrador($pdo);
        cargar_acciones($pdo, $acciones);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
