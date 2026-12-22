<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Entrega\Acceso;
use App\Repositories\Genealogy\Entrega\Clave;
use App\Repositories\Genealogy\Entrega\Gestion;
use App\Repositories\Repository;
use App\Support\Nucleo\Tiempo;

/**
 * Delivering to a persona, with a key, what the site holds about her (bin/persona.php entrega, EntregaController at
 * /e/{token}/). It exists for what a summary written by hand does not give her: what the site hides from a visitor.
 * The owner creates it only AFTER checking who asks (docs/SOLICITUDES.md), because the page shows a living persona's
 * hidden data to whoever has the link and the key.
 *
 * The link and the key travel by two different means. The link holds a random token of which only the SHA-256 hash is
 * stored (a leaked table cannot rebuild a link); the key is stored with password_hash(). Both are shown once, when
 * they are created. A link stops existing (it is a 404, as one made up) when it expires, after MAX_VISTAS good openings
 * or after MAX_INTENTOS wrong keys: whoever guesses cannot do it more than MAX_INTENTOS times per link, even when the
 * guesses arrive at the same moment, because an attempt is reserved with one guarded UPDATE BEFORE the key is checked.
 */
final class EntregaRepository extends Repository
{
    use Acceso;
    use Gestion;
    use Clave;

    /** How many days a delivery lives by default. */
    public const VIGENCIA_DIAS = 7;

    /** How many times it can be opened with the right key. */
    public const MAX_VISTAS = 3;

    /** How many wrong keys it takes before the link stops working. */
    public const MAX_INTENTOS = 5;

    /** The characters of a key: no 0/O, 1/I/L, so it can be read aloud or over the phone without doubt. 12 of 31 are about 59 bits. */
    private const ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** @var int how many characters a key has */
    private const LARGO_CLAVE = 12;

    /** How many times crear() asks for a number when someone else took the one it read. */
    private const INTENTOS_DE_NUMERO = 5;

    /**
     * Creates a delivery for a persona and returns what the owner needs to send: the token of the link and the key,
     * which are not stored and cannot be recovered afterwards.
     *
     * @return array{id: int, token: string, clave: string, vence_en: string}
     * @throws \DomainException when there is no such persona
     */
    public function crear(int $personaId, int $dias = self::VIGENCIA_DIAS, ?int $ahora = null): array
    {
        if ($dias < 1 || $dias > 90) {
            throw new \DomainException('La vigencia es de 1 a 90 días.');
        }
        $ahora ??= time();
        $token = bin2hex(random_bytes(32));
        $clave = self::claveNueva();
        $hash = password_hash(self::normalizar($clave), PASSWORD_DEFAULT);
        $vence = Tiempo::marca($ahora + $dias * 86400);

        $numero = $this->db->transaccionConReintento(function () use ($personaId, $token, $hash, $ahora, $vence): int {
            if ($this->db->fetchValue('SELECT 1 FROM personas WHERE id = ?', [$personaId]) === null) {
                throw new \DomainException("No existe la persona {$personaId}.");
            }
            $numero = $this->db->siguienteNumero('entregas_persona', 'id');
            $this->db->execute(
                'INSERT INTO entregas_persona (id, persona_id, token_hash, clave_hash, creada_en, vence_en) VALUES (?, ?, ?, ?, ?, ?)',
                [$numero, $personaId, hash('sha256', $token), $hash, Tiempo::marca($ahora), $vence]
            );

            return $numero;
        }, self::INTENTOS_DE_NUMERO);

        return ['id' => $numero, 'token' => $token, 'clave' => $clave, 'vence_en' => $vence];
    }
}
