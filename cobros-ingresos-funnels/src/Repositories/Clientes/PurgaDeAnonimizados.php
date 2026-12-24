<?php

declare(strict_types=1);

namespace App\Repositories\Clientes;

use App\Repositories\Consultas;
use App\Nucleo\Database;

/** El final del plazo de una anonimizacion (ver AnonimizacionRepository): borrar los originales vencidos y contarlos. */
final class PurgaDeAnonimizados
{
    use Consultas;

    /**
     * Borra los originales cuyo plazo vencio: desde ahi la anonimizacion es definitiva. Devuelve cuantos clientes. Es lo que corre
     * bin/purgar_anonimizados.php (cron, una vez al dia).
     */
    public function purgarVencidos(): int
    {
        return Database::transaccion(fn (): int => $this->ejecutar('DELETE FROM datos_anonimizados WHERE vence_en <= now()')->rowCount());
    }

    /** Cuantos clientes tienen guardados todavia sus originales con el plazo ya vencido, es decir, los que purgarVencidos() borraria ahora. Los que aun se pueden deshacer no cuentan. */
    public function pendientesDePurga(): int
    {
        return (int) $this->valor('SELECT COUNT(*) FROM datos_anonimizados WHERE vence_en <= now()');
    }
}
