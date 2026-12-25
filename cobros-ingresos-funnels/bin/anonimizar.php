<?php

declare(strict_types=1);

/**
 * Anonimiza a un cliente desde la linea de comandos (migracion 022): borra su nombre, email y ciudad, y los de su usuario del funnel, y
 * se puede deshacer 7 dias. Hace lo mismo que el boton «Anonimizar cliente» de la ficha (AnonimizacionRepository::anonimizarYAuditar), para
 * cuando alguien lo pide por escrito y conviene dejar el pedido a mano. La salida nunca imprime nombre, email ni ciudad: sale en el correo
 * del cron o en el historial de la terminal.
 *
 * Termina con 0 si hizo lo pedido, con 1 si no se pudo (no existe, ya estaba anonimizado, el email no es el suyo, el plazo vencio) y con 2 si
 * los argumentos estan mal.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Nucleo\Database;
use App\Dominio\Validacion;
use App\Nucleo\Argumentos;
use App\Repositories\Clientes\AnonimizacionRepository;
use App\Repositories\Clientes\ClienteRepository;

const USO = <<<'TEXTO'
Uso:
  php bin/anonimizar.php ID --confirmar=EMAIL   anonimiza al cliente ID; EMAIL tiene que ser el suyo (como la pantalla)
  php bin/anonimizar.php ID --simular           dice si se podria anonimizar, sin cambiar nada
  php bin/anonimizar.php ID --deshacer          deshace la anonimizacion, si no pasaron los 7 dias
  php bin/anonimizar.php --ayuda

TEXTO;

$opciones = Argumentos::oSalir(USO, ['--simular', '--deshacer'], ['--confirmar'], conSuelto: true);
$id = Validacion::idDesdeTexto($opciones[''] ?? '');
$confirmar = $opciones['--confirmar'] ?? null;
$simular = isset($opciones['--simular']);
$deshacer = isset($opciones['--deshacer']);

if ($id === null) {
    fwrite(STDERR, (isset($opciones['']) ? "No es un id de cliente: {$opciones['']}" : 'Falta el id del cliente.') . "\n\n" . USO);
    exit(2);
}
if ($simular && $deshacer || ($confirmar !== null && ($simular || $deshacer))) {
    fwrite(STDERR, "--confirmar, --simular y --deshacer no se combinan.\n\n" . USO);
    exit(2);
}
if (!$simular && !$deshacer && $confirmar === null) {
    fwrite(STDERR, "Hay que decir qué hacer: --confirmar=EMAIL para anonimizar, --simular o --deshacer.\n\n" . USO);
    exit(2);
}

try {
    $clientes = new ClienteRepository();
    $anonimizacion = new AnonimizacionRepository();
    $cliente = $clientes->porId($id);

    if ($deshacer) {
        if ($cliente === null) {
            echo "El cliente #{$id} no existe.\n";
            exit(1);
        }
        if (!$anonimizacion->deshacerYAuditar($id, 'por la línea de comandos')) {
            echo "El cliente #{$id} no tiene una anonimización que deshacer, o el plazo de " . AnonimizacionRepository::PLAZO_DIAS . " días ya venció.\n";
            exit(1);
        }
        echo "Cliente #{$id}: se deshizo la anonimización (volvieron su nombre, email y ciudad).\n";
        exit(0);
    }

    if ($cliente === null) {
        echo "El cliente #{$id} no existe.\n";
        exit(1);
    }
    if ($cliente['anonimizado_en'] !== null) {
        echo "El cliente #{$id} ya está anonimizado.\n";
        exit(1);
    }
    if ($simular) {
        echo "El cliente #{$id} se puede anonimizar: se borrarían su nombre, email y ciudad (y los de su usuario del funnel), con "
            . AnonimizacionRepository::PLAZO_DIAS . " días para deshacerlo. No se cambió nada.\n";
        exit(0);
    }
    if (mb_strtolower((string) $confirmar) !== mb_strtolower((string) $cliente['email'])) {
        echo "El email de --confirmar no es el del cliente #{$id}: no se anonimizó.\n";
        exit(1);
    }
    if (!$anonimizacion->anonimizarYAuditar($id, 'por la línea de comandos')) {
        echo "El cliente #{$id} ya está anonimizado.\n";
        exit(1);
    }
    echo "Cliente #{$id}: anonimizado (nombre, email y ciudad). Se puede deshacer durante " . AnonimizacionRepository::PLAZO_DIAS
        . " días con: php bin/anonimizar.php {$id} --deshacer\n";
    exit(0);
} catch (Throwable $e) {
    // El mensaje de PDO no trae datos del cliente: trae el servidor, el usuario o la restriccion violada.
    echo $e instanceof PDOException && Database::esValorRepetido($e)
        ? "El email original del cliente #{$id} ya lo usa otro cliente: no se deshizo nada.\n"
        : 'No se pudo completar: ' . Database::mensajeSinDatos($e) . "\n";
    exit(1);
}
