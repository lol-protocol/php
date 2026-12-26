<?php

declare(strict_types=1);

namespace App\Support\Datos\Migraciones;

/**
 * Finding the SQL scripts of a site, running one and splitting it into statements.
 *
 * Part of App\Support\Datos\Migrator (its constants and state): it only holds the methods.
 */
trait Scripts
{
    /** @return array<string, string> version => path, sorted */
    private function files(string $kind): array
    {
        $files = [];
        foreach (glob("{$this->directory}/{$kind}/*.sql") ?: [] as $path) {
            $files[basename($path, '.sql')] = $path;
        }
        ksort($files, SORT_STRING);
        return $files;
    }

    /**
     * @param list<string> $aplicadas
     * @return array<string, string> version => file of the migrations that are not in $aplicadas, in order
     */
    private function sinAplicar(array $aplicadas): array
    {
        $faltan = [];
        foreach ($this->files('migrations') as $nombre => $archivo) {
            $version = "{$this->namespace}/{$nombre}";
            if (!in_array($version, $aplicadas, true)) {
                $faltan[$version] = $archivo;
            }
        }

        return $faltan;
    }

    private function runFile(string $path): void
    {
        foreach (self::sentencias((string)file_get_contents($path)) as $sql) {
            $this->db->ejecutar($sql);
        }
    }

    /**
     * Splits a script on semicolons that end a line. Our migrations contain
     * no procedural bodies, so this is enough and avoids engine-specific
     * multi-statement handling (PDO's pgsql driver rejects it with bound
     * statements, SQLite silently stops after the first).
     *
     * @return list<string>
     */
    public static function sentencias(string $script): array
    {
        $lines = array_filter(
            preg_split('/\R/', $script) ?: [],
            static fn(string $line) => !str_starts_with(ltrim($line), '--')
        );

        $parts = preg_split('/;\s*$/m', implode("\n", $lines)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn($s) => $s !== ''));
    }
}
