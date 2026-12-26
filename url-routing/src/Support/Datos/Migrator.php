<?php

declare(strict_types=1);

namespace App\Support\Datos;

use App\Support\Datos\Migraciones\Scripts;
use App\Support\Nucleo\Carpetas;
/**
 * Applies database/<site>/migrations/NNN_*.sql in order, once each, tracking
 * them in schema_migrations as "<site>/NNN_name". Each file runs inside a
 * transaction (both SQLite and PostgreSQL support transactional DDL), so a
 * failing migration leaves nothing half-applied.
 *
 * Recording the site in the version means that if two sites are ever pointed
 * at the same database, the second one fails loudly on its first CREATE TABLE
 * instead of silently skipping migrations it believes already ran.
 */
final class Migrator
{
    use Scripts;

    public function __construct(
        private readonly Database $db,
        private readonly string $directory,
        private readonly string $namespace,
    ) {
    }

    public static function delSitio(Database $db, string $site): self
    {
        return new self($db, Carpetas::migraciones($site), $site);
    }

    /** @return list<string> versions applied by this call */
    public function migrar(): array
    {
        $this->db->ejecutar(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version TEXT PRIMARY KEY,
                aplicada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $hechas = [];
        foreach ($this->sinAplicar($this->aplicadas()) as $version => $archivo) {
            $this->db->transaccion(function (Database $db) use ($version, $archivo): void {
                $this->runFile($archivo);
                $db->ejecutar('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
            });
            $hechas[] = $version;
        }

        return $hechas;
    }

    /**
     * Versions that have a file but are not recorded as applied: what `migrate()` would run. All of them when
     * schema_migrations does not exist yet. Changes nothing, so a readiness probe can ask it.
     *
     * @return list<string>
     */
    public function pendientes(): array
    {
        try {
            $aplicadas = $this->aplicadas();
        } catch (\PDOException) {
            $aplicadas = [];
        }

        return array_keys($this->sinAplicar($aplicadas));
    }

    /** @return list<string> the versions schema_migrations records */
    private function aplicadas(): array
    {
        return array_map('strval', array_column($this->db->filas('SELECT version FROM schema_migrations'), 'version'));
    }

    /** Loads the demo data set (development and tests only). */
    public function sembrar(): void
    {
        $this->db->transaccion(function (): void {
            foreach ($this->files('seeds') as $file) {
                $this->runFile($file);
            }
        });
    }
}
