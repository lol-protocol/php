<?php

declare(strict_types=1);

namespace App\Support\Datos\Database;

/** Opens the PDO connection of a site and sets it up for the engine behind it (SQLite or PostgreSQL). */
final class Conexion
{
    public static function abrir(string $dsn, string $user, string $password): \PDO
    {
        if (str_starts_with($dsn, 'sqlite:')) {
            $path = substr($dsn, strlen('sqlite:'));
            if ($path !== ':memory:' && $path !== '' && !is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
        }

        $pdo = new \PDO($dsn, $user, $password, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
            \PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        $driver = (string)$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            // SQLite ignores FOREIGN KEY clauses unless told otherwise; WAL lets
            // readers proceed while a checkout is writing.
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            $pdo->exec('PRAGMA journal_mode = WAL');
            // PostgreSQL's TRANSLATE(), which SQLite lacks: the searches use it
            // to ignore accents (Repository::sinAcentos()), so both engines run the same SQL.
            $pdo->sqliteCreateFunction('translate', [FuncionesSqlite::class, 'traducir'], 3, \PDO::SQLITE_DETERMINISTIC);
            // And octet_length(), which PostgreSQL has and SQLite only since 3.43: sinAcentos() asks it whether a
            // text is all ASCII, to skip the translation. A newer SQLite brings its own, which is faster.
            if (version_compare((string)$pdo->getAttribute(\PDO::ATTR_SERVER_VERSION), '3.43.0', '<')) {
                $pdo->sqliteCreateFunction('octet_length', [FuncionesSqlite::class, 'bytes'], 1, \PDO::SQLITE_DETERMINISTIC);
            }
        }

        if ($driver === 'pgsql') {
            // PostgreSQL compiles (JIT) any query whose estimated cost is high, and the privacy expressions
            // (Privacidad) make a visitor's searches and lists look expensive to it: with 20,000 personas the
            // compilation took 2.5 s of a search that runs in 70 ms without it, on every request. For short
            // queries like this app's it never pays off, so it is off for this connection whatever the server
            // is configured to do. A server without the setting (before PostgreSQL 11) has no JIT to turn off.
            try {
                $pdo->exec('SET jit = off');
            } catch (\PDOException) {
            }
        }

        return $pdo;
    }
}
