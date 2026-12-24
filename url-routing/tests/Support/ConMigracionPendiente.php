<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;

/** Qué le pasa a lo que ya estaba guardado cuando llega una migración. */
trait ConMigracionPendiente
{
    /**
     * Una base de genealogía (SQLite, en memoria) migrada sin $migracion, con lo que guarde $sembrar, y después con ella.
     *
     * @param string $migracion el nombre del archivo, p. ej. 012_pedidos_retiro_avisados.sql
     * @param callable(Database): void $sembrar
     */
    protected function baseAntesYDespuesDe(string $migracion, callable $sembrar): Database
    {
        $sitio = sys_get_temp_dir() . '/migracion-pendiente-' . bin2hex(random_bytes(4));
        $dir = $sitio . '/migrations';
        mkdir($dir, 0777, true);
        $origen = dirname(__DIR__, 2) . '/database/genealogy/migrations/';
        $this->assertFileExists($origen . $migracion);
        $db = new Database('sqlite::memory:');
        $migrador = static fn(): Migrator => new Migrator($db, $sitio, 'genealogy');
        try {
            foreach (glob($origen . '*.sql') ?: [] as $archivo) {
                if (basename($archivo) !== $migracion) {
                    copy($archivo, $dir . '/' . basename($archivo));
                }
            }
            $migrador()->migrate();
            $sembrar($db);
            copy($origen . $migracion, $dir . '/' . $migracion);
            $migrador()->migrate();
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
            @rmdir($sitio);
        }

        return $db;
    }
}
