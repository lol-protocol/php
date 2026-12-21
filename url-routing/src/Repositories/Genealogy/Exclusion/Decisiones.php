<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

/**
 * Verifying, rejecting and revoking an exclusion, each with its event.
 *
 * Part of App\Repositories\Genealogy\ExclusionRepository (its constants and state): it only holds the methods.
 */
trait Decisiones
{
    /**
     * Like solicitar(), but only if the persona has no request open (pendiente or activa): false when she has. The check
     * is the unique index of migration 018, not a read before the write, so two sends at once cannot both get in. A
     * failure that is not that index (the persona has none open) is not hidden: it is thrown again.
     *
     * @throws \InvalidArgumentException before writing anything, when an argument is not valid
     */
    public function solicitarSiLibre(string $id, int $persona, string $solicitante, string $motivo, string $actor, ?int $ahora = null): bool
    {
        try {
            $this->solicitar($id, $persona, $solicitante, $motivo, $actor, $ahora);

            return true;
        } catch (\PDOException $e) {
            if ($this->abiertaPara($persona)) {
                return false;
            }
            throw $e;
        }
    }

    /**
     * pendiente -> activa, with the proof that was checked (what was seen, not a copy of the document). From this
     * moment the person is hidden. False when the request does not exist or is not pendiente.
     *
     * @throws \InvalidArgumentException
     */
    public function verificar(string $id, string $prueba, string $actor, ?int $ahora = null): bool
    {
        $prueba = self::limpio($prueba, 'prueba', self::PRUEBA_MAX, true);

        return $this->cambiar($id, 'pendiente', 'activa', 'verificada', $actor, $ahora, 'prueba = ?', [$prueba]);
    }

    /**
     * pendiente -> rechazada, with a reason from RAZONES. Nothing is hidden. False when the request does not exist or
     * is not pendiente.
     *
     * @throws \InvalidArgumentException
     */
    public function rechazar(string $id, string $razon, string $actor, ?int $ahora = null): bool
    {
        self::deLaLista($razon, self::RAZONES, 'razón');

        return $this->cambiar($id, 'pendiente', 'rechazada', 'rechazada', $actor, $ahora, 'razon = ?', [$razon]);
    }

    /**
     * activa -> revocada: the person is shown again. The proof stays (the record of what was verified). False when
     * the request does not exist or is not activa.
     *
     * @throws \InvalidArgumentException
     */
    public function revocar(string $id, string $actor, ?int $ahora = null): bool
    {
        return $this->cambiar($id, 'activa', 'revocada', 'revocada', $actor, $ahora, null, []);
    }

    /**
     * Moves the request from $desde to $hacia (adding $extra to the SET: the proof or the reason) and appends $evento,
     * together. The WHERE has the state it must still be in. False when no request changed.
     *
     * @param list<string> $valores the values of $extra
     */
    private function cambiar(string $id, string $desde, string $hacia, string $evento, string $actor, ?int $ahora, ?string $extra, array $valores): bool
    {
        $actor = self::limpio($actor, 'actor', self::ACTOR_MAX);
        $cuando = self::fecha($ahora);
        $asigna = "estado = ?, cambiada_en = ?" . ($extra === null ? '' : ", {$extra}");

        return $this->db->transaction(function () use ($id, $desde, $hacia, $evento, $actor, $cuando, $asigna, $valores): bool {
            $cambiadas = $this->db->execute(
                "UPDATE exclusion SET {$asigna} WHERE id = ? AND estado = ?",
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
        $this->db->execute(
            'INSERT INTO exclusion_evento (exclusion_id, orden, tipo, actor, ocurrido_en) VALUES (?, ?, ?, ?, ?)',
            [$id, $orden, $tipo, $actor, $cuando]
        );
    }
}
