<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use PDO;

/**
 * La tabla `schema_migraciones`: qué migraciones se aplicaron, cuándo y con qué suma SHA-256 de su contenido.
 * La crea si falta (también en una base anterior a la suma) y es lo único que lee y escribe de ella.
 */
final class RegistroDeMigraciones
{
    public function __construct(private PDO $pdo)
    {
    }

    public function asegurar(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migraciones (
                nombre      TEXT PRIMARY KEY,
                aplicada_en TIMESTAMPTZ NOT NULL DEFAULT now(),
                suma        TEXT
            )'
        );
        // Una base creada antes de la suma no tiene la columna.
        $this->pdo->exec('ALTER TABLE schema_migraciones ADD COLUMN IF NOT EXISTS suma TEXT');
    }

    /**
     * Las migraciones ya aplicadas, con su suma (null si se aplicaron antes de que existiera la suma).
     *
     * @return array<string, string|null>
     */
    public function aplicadas(): array
    {
        $hechas = [];
        foreach (Fila::todas($this->pdo, 'SELECT nombre, suma FROM schema_migraciones') as $fila) {
            $hechas[Fila::texto($fila, 'nombre')] = Fila::textoONulo($fila, 'suma');
        }

        return $hechas;
    }

    public function anotar(string $nombre, string $suma): void
    {
        $this->pdo->prepare('INSERT INTO schema_migraciones (nombre, suma) VALUES (:nombre, :suma)')
            ->execute(['nombre' => $nombre, 'suma' => $suma]);
    }

    /** Una migración aplicada sin suma adopta la del archivo de ahora. */
    public function adoptar(string $nombre, string $suma): void
    {
        $this->pdo->prepare('UPDATE schema_migraciones SET suma = :suma WHERE nombre = :nombre')
            ->execute(['suma' => $suma, 'nombre' => $nombre]);
    }
}
