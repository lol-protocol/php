<?php

declare(strict_types=1);

/**
 * Takes the daily copy of the sites' databases and deletes the old ones (docs/DESPLIEGUE.md, section 11). Made for
 * cron, which mails whatever a job prints: it prints nothing when everything went well.
 *
 *   php bin/copias.php --destino=/var/backups/url-routing            # genealogy and pos, kept 30 days
 *   php bin/copias.php --destino=... --sitios=genealogy              # only some of them
 *   php bin/copias.php --destino=... --dias=60                       # another retention
 *   php bin/copias.php --destino=... --enviar='rsync -a {archivo} usuario@host:/copias/'
 *   php bin/copias.php --destino=... --cifrar-para=age1...,age1...   # encrypts each copy for these age public keys
 *
 * Each site is read from its own DB_DSN_{SITE} (as the web app does): sqlite: is copied with VACUUM INTO, pgsql: with
 * pg_dump -Fc (so pg_dump and pg_restore must be on the PATH of whoever runs it, with a role that can read the database).
 * The files are «{site}-YYYY-MM-DD.dump|sqlite», readable by their owner alone, checked before they take their name,
 * and a copy older than --dias days is deleted only after that site's new copy succeeded.
 *
 * --enviar runs the owner's command once per new copy to take it off the server («{archivo}» is replaced by the quoted
 * path). The same can come from the environment: COPIAS_DESTINO, COPIAS_DIAS, COPIAS_ENVIAR, COPIAS_CIFRAR_PARA.
 *
 * --cifrar-para encrypts each copy with age (it must be installed: apt install age) for the public keys it names, and the
 * copy ends in «.age». Only public keys are needed here: the server cannot decrypt its own copies, and the private key must
 * be kept somewhere else (restoring needs it: age -d -i clave.txt copia.dump.age > copia.dump). If age fails or is missing
 * the run fails and leaves no plain copy; without the option nothing is encrypted.
 *
 * Two more modes, each alone (they make no copy):
 *
 *   php bin/copias.php --destino=... --vigilar[=2] [--sitios=...]   # says what is wrong with the copies already there
 *   php bin/copias.php --verificar=genealogy-2026-11-14.dump.age --identidad=clave.txt
 *
 * --vigilar is for a second cron, better still on the machine the copies are sent to (a dead server cannot warn): it
 * prints nothing when every site has a copy of the last DIAS days (2 by default), and otherwise says which has none, which
 * is too old and which is empty, and exits 1. --verificar restores a copy for real and prints the rows of every table: a
 * SQLite copy is opened, a PostgreSQL dump is restored into a scratch database that is dropped (createdb, pg_restore, psql
 * and dropdb on the PATH, a role that may create databases, the connection from PGHOST, PGPORT, PGUSER, PGPASSWORD). An
 * encrypted copy needs --identidad, the age private key, so run it where the key is: the server does not have it.
 *
 * Exit code: 0 everything done (and nothing printed, except --verificar, which prints the counts), 1 a copy, a send, a
 * check or a restoration failed (what failed goes to stderr, and the other sites are still copied), 2 usage error.
 */

use App\Cli\Respaldo\Argumentos;
use App\Cli\Respaldo\Hacer;
use App\Cli\Respaldo\Verificar;
use App\Cli\Respaldo\Vigilar;
use App\Support\Nucleo\Config;

require __DIR__ . '/../vendor/autoload.php';

Config::load();

$argumentos = Argumentos::leer($argv);
if (is_string($argumentos)) {
    fwrite(STDERR, $argumentos);
    exit(2);
}

exit(match (true) {
    $argumentos->verificar !== '' => Verificar::ejecutar($argumentos),
    $argumentos->vigilar !== null => Vigilar::ejecutar($argumentos),
    default => Hacer::ejecutar($argumentos),
});
