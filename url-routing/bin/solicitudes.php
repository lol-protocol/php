<?php

declare(strict_types=1);

/**
 * The solicitudes of access, correction or erasure that anyone makes about a persona at /s/{id}/ (see
 * SolicitudRepository and docs/SOLICITUDES.md). Receiving one gives, changes and erases nothing: the owner reads it,
 * checks who asks and answers by hand.
 *
 *   php bin/solicitudes.php                     # the ones waiting: number, persona, right and how long (nothing if none)
 *   php bin/solicitudes.php --ver=N             # one in full, with the e-mail and the text of whoever asked
 *   php bin/solicitudes.php --atender=N [--nota=TEXTO]    # closes it as answered
 *   php bin/solicitudes.php --rechazar=N [--nota=TEXTO]   # closes it as refused (who asks could not be checked, ...)
 *   php bin/solicitudes.php --depurar [--meses=12]        # erases the e-mail and the text of the ones closed long ago, the deliveries with a key that expired long ago, and the e-mails of the exclusions decided long ago
 *   php bin/solicitudes.php --solo-nuevas       # tell about the solicitudes that arrived since the last run, and nothing else
 *
 * The listing is for cron (it mails whatever a job prints, and it prints nothing when nothing waits) and, like
 * bin/pedidos-retiro.php, never says who asked nor what they wrote: cron mail travels in the clear. Only --ver does,
 * on the terminal of the owner. The note of a closing is for the owner's records: say what was done, not the data.
 * --depurar prints only a count of each. The retention is --meses, else SOLICITUD_CONSERVAR_MESES, else 12. The deliveries
 * with a key (persona.php entrega) hold only hashes and dates; the ones that expired that long ago are deleted outright,
 * and so is the e-mail of an exclusion (/q/{id}/) that was verified or rejected that long ago; the exclusion itself stays.
 *
 * Both notices also count the exclusion requests of /q/{id}/ (and how many ask for a temporary block, due in two working
 * days), without the persona's number: that someone asked not to appear already says something. They are answered in /x/.
 *
 * --solo-nuevas is for a job that runs every few minutes: it prints (number, persona and right, never who asked nor what they
 * wrote) only when a solicitud arrived that it has not announced before, and is silent otherwise. Each one is announced once
 * (solicitudes_persona.avisada_en): it is the notice that something just came in, where the listing is the reminder of what
 * still waits. It goes alone: no other option, and exit code 0.
 *
 * Exit code: 0 done (or nothing to say), 1 there is no such solicitud or it was closed already, 2 usage error or a
 * database that is not ready.
 */

use App\Cli\Consola;
use App\Cli\Solicitudes\Argumentos;
use App\Cli\Solicitudes\Cambiar;
use App\Cli\Solicitudes\Consultar;
use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Datos\Database;
use App\Support\Nucleo\Config;

require __DIR__ . '/../vendor/autoload.php';

Config::load();

$argumentos = Consola::oUso(Argumentos::leer($argv));

try {
    $db = Database::delSitio('genealogy');
    $repo = new SolicitudRepository($db);

    exit(match ($argumentos->accion) {
        'ver' => Consultar::ver($repo, $argumentos),
        'atender', 'rechazar' => Cambiar::cerrar($repo, $argumentos),
        'nuevas' => Consultar::nuevas($db, $repo),
        'depurar' => Cambiar::depurar($db, $repo, $argumentos),
        default => Consultar::pendientes($db, $repo),
    });
} catch (\PDOException) {
    Consola::baseNoLista('las solicitudes');
}
