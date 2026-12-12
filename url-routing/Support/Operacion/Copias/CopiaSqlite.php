<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** A SQLite database: copied with VACUUM INTO and checked, and read back table by table. */
final class CopiaSqlite
{
    public static function copiar(string $origen, string $final): void
    {
        if ($origen === '' || $origen === ':memory:' || !is_file($origen)) {
            throw new \RuntimeException("No existe la base SQLite {$origen}.");
        }
        $parcial = $final . '.parcial';
        @unlink($parcial);

        try {
            // VACUUM INTO is SQLite's own consistent copy (it reads through the WAL), unlike cp.
            $pdo = self::abrir($origen);
            $pdo->exec('VACUUM INTO ' . $pdo->quote($parcial));
            $pdo = null;

            $copia = self::abrir($parcial);
            $integridad = $copia->query('PRAGMA integrity_check');
            $tablas = $copia->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table'");
            if ($integridad === false || $tablas === false) {
                throw new \RuntimeException('No se pudo comprobar la copia de SQLite.');
            }
            $integridad = $integridad->fetchColumn();
            $tablas = (int)$tablas->fetchColumn();
            $copia = null;
            if ($integridad !== 'ok' || $tablas === 0) {
                throw new \RuntimeException('La copia de SQLite no pasó la comprobación (integrity_check o sin tablas).');
            }
            Archivos::cerrar($parcial, $final);
        } catch (\PDOException $e) {
            @unlink($parcial);
            throw new \RuntimeException('No se pudo copiar la base SQLite: ' . $e->getMessage(), 0, $e);
        } catch (\RuntimeException $e) {
            @unlink($parcial);
            throw $e;
        }
    }

    /**
     * Opens the copy (integrity_check) and counts the rows of every table.
     *
     * @return array<string, int>
     */
    public static function contar(string $ruta): array
    {
        try {
            $pdo = self::abrir($ruta);
            $integridad = $pdo->query('PRAGMA integrity_check');
            if ($integridad === false || $integridad->fetchColumn() !== 'ok') {
                throw new \RuntimeException('La copia de SQLite no pasa integrity_check.');
            }
            $nombres = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
            $tablas = [];
            foreach ($nombres === false ? [] : $nombres->fetchAll(\PDO::FETCH_COLUMN) as $nombre) {
                $cuenta = $pdo->query('SELECT COUNT(*) FROM "' . str_replace('"', '""', (string)$nombre) . '"');
                $tablas[(string)$nombre] = $cuenta === false ? 0 : (int)$cuenta->fetchColumn();
            }

            return $tablas;
        } catch (\PDOException $e) {
            throw new \RuntimeException('No se pudo abrir la copia de SQLite: ' . $e->getMessage(), 0, $e);
        }
    }

    private static function abrir(string $ruta): \PDO
    {
        return new \PDO('sqlite:' . $ruta, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
    }
}
