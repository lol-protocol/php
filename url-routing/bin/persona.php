<?php

declare(strict_types=1);

/**
 * What the site holds about a persona, and erasing it (see SupresionRepository). For the owner, from the command
 * line. The web app changes and erases nothing: the owner's panel (/0/4/) only makes a delivery (entrega) for a pending
 * solicitud and shows what a correction would do (rectificar without --confirmar).
 *
 *   php bin/persona.php acceso <id>                              # everything held about her, as JSON
 *   php bin/persona.php resumen <id>                             # a draft of what to tell her: what a visitor sees and counts of the rest
 *   php bin/persona.php suprimir <id> [--pedido=N]               # shows what would be removed
 *   php bin/persona.php suprimir <id> [--pedido=N] --confirmar   # does it (it cannot be undone without a backup)
 *   php bin/persona.php rectificar <id> <tabla.columna>=<valor> [--suceso=N] [--pedido=N]   # shows what a correction would do
 *   php bin/persona.php rectificar <id> <tabla.columna>=<valor> [--suceso=N] [--pedido=N] --confirmar   # does it
 *   php bin/persona.php rectificacion <id> <tabla.columna> [--pedido=N]  # records a correction made by hand
 *   php bin/persona.php entrega <id> [--dias=7]                  # a link and a key to read what is held about her, hidden part included
 *   php bin/persona.php entrega <id> --revocar                   # ends every delivery of hers that still works
 *   php bin/persona.php reaplicar                                # lists who came back after restoring a backup
 *   php bin/persona.php reaplicar --confirmar                    # and removes them again
 *
 * --pedido=N is the pedido de retiro that asked for it: for suprimir it is recorded and left as 'retirado' with a note;
 * for rectificar and rectificacion it is only recorded (the field, never the values). rectificar changes one field of
 * the ficha (see RectificacionRepository::CAMPOS), says whether it changes what a visitor sees and, without
 * --confirmar, changes nothing; --suceso=N is the event, for the fields of sucesos.
 * entrega is for AFTER checking who asks (docs/SOLICITUDES.md): the page it makes shows what the site hides from a visitor.
 * It prints the link and the key once, and they must go by two different means; only their hashes are stored.
 * Exit code: 0 done, 1 there is no such persona/pedido, 2 usage error or a database that is not ready.
 * The database comes from DB_DSN_GENEALOGY (or .env), as for the web app.
 */

use App\Cli\Persona\Argumentos;
use App\Cli\Persona\Consultar;
use App\Cli\Persona\Entrega;
use App\Cli\Persona\Reaplicar;
use App\Cli\Persona\Rectificar;
use App\Cli\Persona\Suprimir;
use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Datos\Database;
use App\Support\Nucleo\Config;

require __DIR__ . '/../vendor/autoload.php';

Config::load();

$argumentos = Argumentos::leer($argv);
if ($argumentos === null) {
    fwrite(STDERR, Argumentos::USO);
    exit(2);
}

try {
    $db = Database::forSite('genealogy');
    $repo = new SupresionRepository($db);

    exit(match ($argumentos->orden) {
        'reaplicar' => Reaplicar::ejecutar($repo, $argumentos),
        'rectificar' => Rectificar::corregir($db, $argumentos),
        'rectificacion' => Rectificar::anotar($repo, $argumentos),
        'resumen' => Consultar::resumen($repo, $argumentos),
        'entrega' => Entrega::ejecutar($db, $argumentos),
        'acceso' => Consultar::acceso($repo, $argumentos),
        default => Suprimir::ejecutar($db, $repo, $argumentos),
    });
} catch (\DomainException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
} catch (\PDOException) {
    fwrite(STDERR, "No se pudo leer la base (¿falta correr bin/migrate.php genealogy?).\n");
    exit(2);
}
