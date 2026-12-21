<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Entrega;

/**
 * Whether a delivery is still valid and opening it with its key.
 *
 * Part of App\Repositories\Genealogy\EntregaRepository (its constants and state): it only holds the methods.
 */
trait Acceso
{
    /** Whether a link is alive: it exists, has not expired and has neither its views nor its attempts used up. */
    public function vigente(string $token, ?int $ahora = null): bool
    {
        return $this->db->fetchValue(
            'SELECT 1 FROM entregas_persona WHERE token_hash = ? AND vence_en > ? AND vistas < ? AND intentos < ?',
            [hash('sha256', $token), date('Y-m-d H:i:s', $ahora ?? time()), self::MAX_VISTAS, self::MAX_INTENTOS]
        ) !== null;
    }

    /**
     * Opens a delivery with its key. Returns the persona it is about when the key is right, 'clave' when it is wrong
     * (the attempt is counted), and null when the link does not exist or no longer works (expired, used up, locked):
     * the caller answers 404 to that, the same as to a link made up.
     *
     * @return int|'clave'|null
     */
    public function abrir(string $token, string $clave, ?int $ahora = null): int|string|null
    {
        $hash = hash('sha256', $token);
        $cuando = date('Y-m-d H:i:s', $ahora ?? time());

        // One guarded UPDATE reserves the attempt: it only changes a row that is still alive, so a burst of guesses at the
        // same moment gets at most MAX_INTENTOS of them through, however many arrive.
        $reservada = $this->db->execute(
            'UPDATE entregas_persona SET intentos = intentos + 1 WHERE token_hash = ? AND vence_en > ? AND vistas < ? AND intentos < ?',
            [$hash, $cuando, self::MAX_VISTAS, self::MAX_INTENTOS]
        );
        if ($reservada !== 1) {
            return null;
        }

        $fila = $this->db->fetchOne('SELECT id, persona_id, clave_hash FROM entregas_persona WHERE token_hash = ?', [$hash]);
        if ($fila === null || !password_verify(self::normalizar($clave), (string)$fila['clave_hash'])) {
            return 'clave';
        }

        // The right key: the attempt it used goes back, and the opening is counted (still guarded: the views are limited).
        $abierta = $this->db->execute(
            'UPDATE entregas_persona SET intentos = 0, vistas = vistas + 1, ultima_vista_en = ? WHERE id = ? AND vistas < ?',
            [$cuando, (int)$fila['id'], self::MAX_VISTAS]
        );

        return $abierta === 1 ? (int)$fila['persona_id'] : null;
    }
}
