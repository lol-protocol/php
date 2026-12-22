<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use PDO;
use RuntimeException;

/**
 * Aplica en orden los archivos database/migraciones/NNN_nombre.sql que faltan, cada uno en su
 * transacción, y los anota en `schema_migraciones`. Correrlo otra vez no hace nada.
 * Una migración ya aplicada no se edita: se agrega otra con el número siguiente. Para que eso no
 * dependa de la buena voluntad, cada migración se anota con la suma SHA-256 de su contenido (con los
 * fines de línea normalizados) y, en la corrida siguiente, si el archivo de una ya aplicada cambió, el
 * migrador se detiene antes de aplicar nada y dice cuáles. Una base anterior a esta suma, que tiene
 * migraciones aplicadas sin ella, adopta la de los archivos que hay en ese momento, una sola vez.
 *
 * Toma un candado asesor de PostgreSQL mientras trabaja: si dos instancias migran a la vez (dos
 * servidores que arrancan juntos), la segunda espera a que termine la primera y luego no encuentra
 * nada pendiente. El candado es de la sesión, así que se libera solo si la conexión se cae.
 */
final class Migrador
{
    /** Clave del candado asesor. Cualquier número fijo sirve; otro módulo debe usar otra. */
    public const CLAVE_CANDADO = 7314201;

    private CarpetaDeMigraciones $carpeta;

    public function __construct(private PDO $pdo, string $carpeta)
    {
        $this->carpeta = new CarpetaDeMigraciones($carpeta);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /** @return list<string> los nombres que se aplicaron ahora (vacío si no había pendientes) */
    public function aplicar(): array
    {
        $this->pdo->query('SELECT pg_advisory_lock(' . self::CLAVE_CANDADO . ')');
        try {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS schema_migraciones (
                    nombre      TEXT PRIMARY KEY,
                    aplicada_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                    suma        TEXT
                )'
            );
            // Una base creada antes de la suma no tiene la columna.
            $this->pdo->exec('ALTER TABLE schema_migraciones ADD COLUMN IF NOT EXISTS suma TEXT');

            $archivos = $this->carpeta->archivos();
            $hechas = $this->aplicadas();
            $this->exigirQueNoHayanCambiado($archivos, $hechas);

            $nuevas = [];
            foreach ($archivos as $nombre => $ruta) {
                if (array_key_exists($nombre, $hechas)) {
                    continue;
                }
                $sql = $this->carpeta->leer($ruta);
                Transaccion::en($this->pdo, function () use ($sql, $nombre): void {
                    $this->pdo->exec($sql);
                    $insertar = $this->pdo->prepare('INSERT INTO schema_migraciones (nombre, suma) VALUES (:nombre, :suma)');
                    $insertar->execute(['nombre' => $nombre, 'suma' => CarpetaDeMigraciones::suma($sql)]);
                });
                $nuevas[] = $nombre;
            }

            return $nuevas;
        } finally {
            $this->pdo->query('SELECT pg_advisory_unlock(' . self::CLAVE_CANDADO . ')');
        }
    }

    /**
     * Las migraciones ya aplicadas, con su suma (null si se aplicaron antes de que existiera la suma).
     *
     * @return array<string, string|null>
     */
    private function aplicadas(): array
    {
        $hechas = [];
        foreach (Fila::todas($this->pdo, 'SELECT nombre, suma FROM schema_migraciones') as $fila) {
            $hechas[Fila::texto($fila, 'nombre')] = Fila::textoONulo($fila, 'suma');
        }

        return $hechas;
    }

    /**
     * Si el archivo de una migración ya aplicada cambió, se detiene antes de aplicar nada. Las que se
     * aplicaron sin suma adoptan la del archivo actual. No se mira lo contrario (una aplicada cuyo archivo
     * ya no está): una migración se puede archivar, y eso no la cambia.
     *
     * @param array<string, string> $archivos
     * @param array<string, string|null> $hechas
     */
    private function exigirQueNoHayanCambiado(array $archivos, array $hechas): void
    {
        $cambiadas = [];
        foreach ($archivos as $nombre => $ruta) {
            if (!array_key_exists($nombre, $hechas)) {
                continue;
            }
            $actual = CarpetaDeMigraciones::suma($this->carpeta->leer($ruta));
            if ($hechas[$nombre] === null) {
                $adoptar = $this->pdo->prepare('UPDATE schema_migraciones SET suma = :suma WHERE nombre = :nombre');
                $adoptar->execute(['suma' => $actual, 'nombre' => $nombre]);
            } elseif (!hash_equals($hechas[$nombre], $actual)) {
                $cambiadas[] = $nombre;
            }
        }
        if ($cambiadas !== []) {
            throw new RuntimeException(
                'Estas migraciones cambiaron después de aplicarse: ' . implode(', ', $cambiadas)
                . '. Una migración aplicada no se edita: agrega otra con el número siguiente.'
            );
        }
    }
}
