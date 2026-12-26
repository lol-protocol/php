<?php

declare(strict_types=1);

/**
 * Applies pending migrations for a site, optionally loading the demo data.
 *
 *   php bin/migrate.php genealogy            # apply migrations
 *   php bin/migrate.php pos --seed           # apply + load demo data (dev only)
 *
 * The database comes from DB_DSN_<SITE> (or .env), exactly as the web app
 * resolves it, or a local SQLite file under var/ when it is not set. There is
 * deliberately no shared DB_DSN — see docs/DATABASE.md.
 */

use App\Cli\Consola;
use App\Support\Nucleo\Config;
use App\Support\Datos\Database;
use App\Support\Datos\Migrator;

require __DIR__ . '/../vendor/autoload.php';

Config::load();

$site = $argv[1] ?? '';
if (!in_array($site, ['genealogy', 'pos'], true)) {
    Consola::salir("Uso: php bin/migrate.php <genealogy|pos> [--seed]\n", Consola::USO);
}

$db = Database::delSitio($site);
$migrator = Migrator::delSitio($db, $site);

$aplicadas = $migrator->migrar();
echo $aplicadas === []
    ? "{$site} ({$db->driver()}): sin migraciones pendientes\n"
    : "{$site} ({$db->driver()}): aplicadas " . implode(', ', $aplicadas) . "\n";

if (in_array('--seed', $argv, true)) {
    $migrator->sembrar();
    echo "{$site}: datos de demostración cargados\n";
}
