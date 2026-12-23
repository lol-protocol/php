<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Nucleo\Database;
use PDO;

/** El final del plazo de una anonimizacion (ver AnonimizacionRepository): borrar los originales vencidos y contarlos. */
final class PurgaDeAnonimizados
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /**
     * Borra los originales cuyo plazo vencio: desde ahi la anonimizacion es definitiva. Devuelve cuantos clientes. Es lo que corre
     * bin/purgar_anonimizados.php (cron, una vez al dia).
     */
    public function purgarVencidos(): int
    {
        return Database::transaccion(function (): int {
            $stmt = $this->db->prepare('DELETE FROM datos_anonimizados WHERE vence_en <= now()');
            $stmt->execute();

            return $stmt->rowCount();
        });
    }

    /** Cuantos clientes tienen guardados todavia sus originales con el plazo ya vencido, es decir, los que purgarVencidos() borraria ahora. Los que aun se pueden deshacer no cuentan. */
    public function pendientesDePurga(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM datos_anonimizados WHERE vence_en <= now()')->fetchColumn();
    }
}
