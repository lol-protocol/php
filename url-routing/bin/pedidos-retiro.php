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

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Nucleo\Config;
use App\Support\Datos\Database;

require __DIR__ . '/../vendor/autoload.php';

Config::load();

$uso = "Uso: php bin/pedidos-retiro.php [--horas=24] [--ocultar [--solo-ocultados]] [--depurar [--meses=12]] | --solo-nuevos\n";
$ocultar = false;
$soloOcultados = false;
$horas = Config::getInt('RETIRO_PLAZO_HORAS', RetiroRepository::PLAZO_HORAS);
$depurar = false;
$soloNuevos = false;
$meses = Config::getInt('RETIRO_CONSERVAR_MESES', RetiroRepository::CONSERVAR_MESES);
foreach (array_slice($argv, 1) as $argumento) {
    if ($argumento === '--ocultar') {
        $ocultar = true;
    } elseif ($argumento === '--solo-ocultados') {
        $soloOcultados = true;
    } elseif ($argumento === '--solo-nuevos') {
        $soloNuevos = true;
    } elseif ($argumento === '--depurar') {
        $depurar = true;
    } elseif (preg_match('/^--meses=(\d+)$/', $argumento, $m) === 1) {
        $meses = (int)$m[1];
    } elseif (preg_match('/^--horas=(\d+)$/', $argumento, $m) === 1) {
        $horas = (int)$m[1];
    } else {
        fwrite(STDERR, $uso);
        exit(2);
    }
}
if ($horas < 1 || $horas > 8760) {
    fwrite(STDERR, $uso . "El plazo es un número de horas de 1 a 8760.\n");
    exit(2);
}
if ($soloOcultados && !$ocultar) {
    fwrite(STDERR, $uso . "--solo-ocultados va con --ocultar: sin ocultar nada no tendría nada que decir.\n");
    exit(2);
}

if ($soloNuevos && ($ocultar || $depurar || count($argv) > 2)) {
    fwrite(STDERR, $uso . "--solo-nuevos va solo: es el aviso de lo que llegó, sin listado, ocultamiento ni depuración.\n");
    exit(2);
}

if ($meses < 1 || $meses > 240) {
    fwrite(STDERR, $uso . "La conservación es un número de meses de 1 a 240.\n");
    exit(2);
}

try {
    $repo = new RetiroRepository(Database::forSite('genealogy'));
    if ($soloNuevos) {
        $nuevos = $repo->avisarNuevos();
        if ($nuevos !== []) {
            echo count($nuevos) === 1 ? "Llegó 1 pedido de retiro:\n" : 'Llegaron ' . count($nuevos) . " pedidos de retiro:\n";
            foreach ($nuevos as $n) {
                printf("  n.º %d  %s %d  «%s»\n", $n['id'], $n['tipo'], $n['recurso_id'], RetiroRepository::MOTIVOS[$n['motivo']] ?? $n['motivo']);
            }
            echo "\nDecide en /0/3/: ocultar mientras revisa, retirar o rechazar.\n";
        }
        exit(0);
    }
    $pendientes = $repo->pendientes();
    // Read before hiding: the ones this very run hides are already in the list above.
    $ocultos = $soloOcultados ? [] : $repo->ocultosSinDecidir();
    $ocultados = $ocultar ? $repo->ocultarVencidos($horas) : [];
    $depurados = $depurar ? $repo->depurar($meses) : [];
} catch (\PDOException $e) {
    fwrite(STDERR, "No se pudo leer los pedidos de retiro (¿falta correr bin/migrate.php genealogy?).\n");
    exit(2);
}

if ($depurados !== []) {
    echo count($depurados) === 1
        ? "Se borraron los datos personales de 1 pedido resuelto hace más de {$meses} meses.\n"
        : 'Se borraron los datos personales de ' . count($depurados) . " pedidos resueltos hace más de {$meses} meses.\n";
}
if (($pendientes === [] && $ocultos === []) || ($soloOcultados && $ocultados === [])) {
    exit(0);
}

$espera = static fn(int $h): string => $h < 24 ? "{$h} h" : intdiv($h, 24) . ' d ' . ($h % 24) . ' h';
$tarde = static fn(array $p): bool => $p['horas'] >= $horas;

$vencidos = 0;
if ($pendientes !== []) {
    echo count($pendientes) === 1
        ? "1 pedido de retiro espera respuesta (plazo: {$horas} h):\n"
        : count($pendientes) . " pedidos de retiro esperan respuesta (plazo: {$horas} h):\n";
}
foreach ($pendientes as $p) {
    $queda = in_array($p['id'], $ocultados, true) ? 'VENCIDO: oculto automáticamente' : ($tarde($p) ? 'VENCIDO' : '');
    if ($tarde($p) && !in_array($p['id'], $ocultados, true)) {
        $vencidos++;
    }
    printf(
        "  n.º %d  %s %d  «%s»  espera hace %s%s\n",
        $p['id'],
        $p['tipo'],
        $p['recurso_id'],
        RetiroRepository::MOTIVOS[$p['motivo']] ?? $p['motivo'],
        $espera($p['horas']),
        $queda === '' ? '' : "  {$queda}"
    );
}
if ($pendientes !== []) {
    echo "\nDecide en /0/3/: ocultar mientras revisa, retirar o rechazar.\n";
}

if ($ocultos !== []) {
    echo ($pendientes === [] ? '' : "\n") . (count($ocultos) === 1
        ? "1 pedido de retiro oculto sigue sin decidirse (su página sigue en 410):\n"
        : count($ocultos) . " pedidos de retiro ocultos siguen sin decidirse (sus páginas siguen en 410):\n");
    foreach ($ocultos as $o) {
        printf(
            "  n.º %d  %s %d  «%s»  oculto hace %d d%s\n",
            $o['id'],
            $o['tipo'],
            $o['recurso_id'],
            RetiroRepository::MOTIVOS[$o['motivo']] ?? $o['motivo'],
            $o['dias'],
            $o['dias'] >= $meses * 30 ? "  (más de {$meses} meses: sus datos personales siguen guardados hasta que lo decidas)" : ''
        );
    }
    echo "\nDecide en /0/3/: retirar o rechazar (con --depurar se borran sus datos personales a los {$meses} meses de resuelto).\n";
}

exit($vencidos > 0 ? 1 : 0);
