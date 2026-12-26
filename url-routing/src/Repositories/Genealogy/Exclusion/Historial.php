<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

use App\Support\Nucleo\Tiempo;

/**
 * Cambiar el estado de una solicitud y dejar su evento, juntos. Es lo común a verificar, rechazar y revocar.
 *
 * Es parte de App\Repositories\Genealogy\ExclusionRepository (su base y sus listas): solo tiene los métodos.
 * `evento()` solo hace INSERT: nada de esta clase toca un evento ya escrito (ExclusionRepositoryTest lo comprueba
 * leyendo el código de esta carpeta).
 */
trait Historial
{
    /**
     * Moves the request from $desde to $hacia (adding $asignacionExtra to the SET: the proof or the reason) and appends $evento,
     * together. The WHERE has the state it must still be in. False when no request changed.
     *
     * @param list<string> $valores the values of $asignacionExtra
     */
    private function cambiar(string $id, string $desde, string $hacia, string $evento, string $actor, ?int $ahora, ?string $asignacionExtra, array $valores): bool
    {
        $actor = self::limpio($actor, 'actor', self::ACTOR_MAX);
        $cuando = Tiempo::marca($ahora);
        $asignaciones = "estado = ?, cambiada_en = ?" . ($asignacionExtra === null ? '' : ", {$asignacionExtra}");

        return $this->db->transaccion(function () use ($id, $desde, $hacia, $evento, $actor, $cuando, $asignaciones, $valores): bool {
            $cambiadas = $this->db->ejecutar(
                "UPDATE exclusion SET {$asignaciones} WHERE id = ? AND estado = ?",
                [$hacia, $cuando, ...$valores, $id, $desde]
            );
            if ($cambiadas !== 1) {
                return false;
            }
            $this->evento($id, $evento, $actor, $cuando);

            return true;
        });
    }

    /** Appends one event. Only INSERT: nothing in this class touches an event that is already written. */
    private function evento(string $id, string $tipo, string $actor, string $cuando): void
    {
        $orden = $this->db->siguienteNumero('exclusion_evento', 'orden', ['exclusion_id' => $id]);
        $this->db->ejecutar(
            'INSERT INTO exclusion_evento (exclusion_id, orden, tipo, actor, ocurrido_en) VALUES (?, ?, ?, ?, ?)',
            [$id, $orden, $tipo, $actor, $cuando]
        );
    }
}
