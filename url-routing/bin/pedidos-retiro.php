<?php

declare(strict_types=1);

/**
 * Watches the pedidos de retiro (/r/{id}/) that wait for the owner in /0/3/. Made for cron, which mails
 * whatever a job prints to whoever MAILTO names: it prints nothing when there is nothing waiting.
 *
 *   php bin/pedidos-retiro.php                  # list what is waiting, flagging what is late
 *   php bin/pedidos-retiro.php --ocultar        # and hide the late ones while they are reviewed
 *   php bin/pedidos-retiro.php --ocultar --solo-ocultados   # same, but print only when it hid something
 *   php bin/pedidos-retiro.php --horas=48       # another deadline (default: RETIRO_PLAZO_HORAS, else 24)
 *
 * Hiding is the owner's decision, so it only happens with --ocultar: receiving a pedido hides nothing,
 * or anyone could take any page down. With the flag, a pedido that is still pending after the deadline
 * is hidden (state 'oculto', as if the owner had pressed "ocultar mientras revisa") and its record says
 * it was automatic and why. One the owner decides meanwhile is never touched.
 *
 * The daily run (the one without --solo-ocultados) also lists the pedidos that are hidden and still undecided,
 * with the days they have been: once hidden a pedido leaves the list above, and without this one nobody would
 * be reminded that its page is still down and that the sender's e-mail and text are still stored. It lists them,
 * never decides them, and it does not change the exit code.
 *
 * The listing has the number, the page and the reason of each pedido, and how long it has waited: never
 * who asked nor what they wrote, because cron mail travels in the clear.
 *
 * It lists everything that waits on every run, so a job that runs every half hour would mail every half hour
 * for as long as one pedido waits. --solo-ocultados is for that job: it prints (the same listing) only on the
 * run that hid something, so the owner learns a page went down and is not told again at the next run. The
 * daily job without it is the reminder of what still waits.
 *
 *   php bin/pedidos-retiro.php --solo-nuevos    # tell about the pedidos that arrived since the last run, and nothing else
 *
 * --solo-nuevos is for a job that runs every few minutes: it prints (number, page and reason, never who asked nor
 * what they wrote) only when a pedido arrived that it has not announced before, and is silent otherwise. Each pedido
 * is announced once (pedidos_retiro.avisado_en): it is the notice that something just came in, where the daily
 * listing is the reminder of what still waits. It goes alone: no listing, no hiding, no purge, exit code 0.
 *
 *   php bin/pedidos-retiro.php --depurar        # erase the personal data of pedidos resolved long ago
 *   php bin/pedidos-retiro.php --depurar --meses=6   # another retention (default: RETIRO_CONSERVAR_MESES, else 12)
 *
 * A pedido holds the requester's email and what they wrote. Once it is 'retirado' or 'rechazado' and its last
 * event is older than the retention, --depurar blanks contacto, detalle and the filter marks and stamps
 * depurado_en. Number, page, reason, state and history stay. Like --ocultar it happens only with the flag, and
 * it prints only a count, never what it erased.
 *
 * Exit code: 0 when nothing is late, 1 when some pedido is late and still pending, 2 on a usage error
 * or when the database is not ready.
 */

use App\Cli\PedidosRetiro\Argumentos;
use App\Cli\PedidosRetiro\AvisoDeNuevos;
use App\Cli\PedidosRetiro\Listado;
use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Datos\Database;
use App\Support\Nucleo\Config;

require __DIR__ . '/../vendor/autoload.php';

Config::load();

$argumentos = Argumentos::leer(
    $argv,
    Config::getInt('RETIRO_PLAZO_HORAS', RetiroRepository::PLAZO_HORAS),
    Config::getInt('RETIRO_CONSERVAR_MESES', RetiroRepository::CONSERVAR_MESES),
);
if (is_string($argumentos)) {
    fwrite(STDERR, $argumentos);
    exit(2);
}

try {
    $repo = new RetiroRepository(Database::forSite('genealogy'));
    if ($argumentos->soloNuevos) {
        exit(AvisoDeNuevos::ejecutar($repo));
    }
    $pendientes = $repo->pendientes();
    // Read before hiding: the ones this very run hides are already in the list above.
    $ocultos = $argumentos->soloOcultados ? [] : $repo->ocultosSinDecidir();
    $ocultados = $argumentos->ocultar ? $repo->ocultarVencidos($argumentos->horas) : [];
    $depurados = $argumentos->depurar ? $repo->depurar($argumentos->meses) : [];
} catch (\PDOException $e) {
    fwrite(STDERR, "No se pudo leer los pedidos de retiro (¿falta correr bin/migrate.php genealogy?).\n");
    exit(2);
}

exit(Listado::imprimir($pendientes, $ocultos, $ocultados, $depurados, $argumentos));
