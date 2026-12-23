<?php

declare(strict_types=1);

/**
 * Hace un respaldo de la base con pg_dump y borra los viejos. Pensado para cron, una vez por dia.
 *
 * Uso:
 *   php bin/respaldar.php                        respalda en RESPALDOS_CARPETA (por defecto, datos/dinamicos/respaldos/ del proyecto)
 *   php bin/respaldar.php --carpeta=/var/backups/cobros
 *   php bin/respaldar.php --dias=30              cuantos dias conservar los respaldos (14 por defecto)
 *   php bin/respaldar.php --ayuda
 *
 * Variables: las DB_* de la app, y ademas RESPALDOS_CARPETA, PG_DUMP y PG_RESTORE (la ruta de esos
 * dos programas, si no estan en el PATH).
 *
 * Lo normal sale por la salida estandar; lo que pide atencion (un respaldo mucho mas chico que el
 * anterior) o un error, por la de errores, que es la que cron manda por mail. Termina con 0 si el
 * respaldo salio y se pudo leer, con 1 si no (no queda un archivo a medias, y no se borra ningun
 * respaldo anterior) y con 2 si los argumentos estan mal. Ver el README, "Respaldos".
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Nucleo\Argumentos;
use App\Respaldo\TamanoDeRespaldo;
use App\Nucleo\Config;
use App\Respaldo\RespaldoDeLaBase;
use App\Respaldo\RespaldoFallido;

const USO = <<<'TEXTO'
Uso:
  php bin/respaldar.php                        respalda en RESPALDOS_CARPETA (por defecto, datos/dinamicos/respaldos/ del proyecto)
  php bin/respaldar.php --carpeta=/var/backups/cobros
  php bin/respaldar.php --dias=30              cuantos dias conservar los respaldos (14 por defecto)
  php bin/respaldar.php --ayuda

TEXTO;

$opciones = Argumentos::oSalir(USO, [], ['--carpeta', '--dias']);
$carpeta = $opciones['--carpeta'] ?? Config::variable('RESPALDOS_CARPETA', dirname(__DIR__) . '/datos/dinamicos/respaldos');
$dias = $opciones['--dias'] ?? (string) RespaldoDeLaBase::DIAS_POR_DEFECTO;
if (preg_match('/^[1-9]\d{0,3}$/', $dias) !== 1) {
    fwrite(STDERR, "--dias es un número de días de 1 en adelante.\n\n" . USO);
    exit(2);
}

try {
    $resultado = RespaldoDeLaBase::desdeElEntorno($carpeta, (int) $dias)->respaldar();
} catch (RespaldoFallido | InvalidArgumentException | RuntimeException $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}

printf("Respaldo hecho: %s (%s)\n", $resultado['archivo'], TamanoDeRespaldo::legible($resultado['bytes']));
if ($resultado['eliminados'] !== []) {
    printf("Borrados por viejos (más de %d días): %s\n", (int) $dias, implode(', ', $resultado['eliminados']));
}
if ($resultado['advertencias'] !== []) {
    fwrite(STDERR, "Pide atención:\n  " . implode("\n  ", $resultado['advertencias']) . "\n");
}
