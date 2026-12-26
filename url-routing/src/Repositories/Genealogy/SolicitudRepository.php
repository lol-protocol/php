<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Solicitud\Gestion;
use App\Repositories\Genealogy\Solicitud\Listados;
use App\Repositories\Repository;
use App\Support\Nucleo\Config;
use App\Support\Nucleo\Tiempo;

/**
 * The solicitudes of access, correction or erasure that anyone makes about a persona at /s/{id}/ (SolicitudController),
 * and what the owner does with them (bin/solicitudes.php). Receiving one gives, changes and erases nothing: the owner
 * answers it by hand after checking who asks (docs/SOLICITUDES.md).
 *
 * A solicitud holds the e-mail and the text of whoever asked, which are their data: depurar() blanks them once a
 * closed solicitud is old enough, and leaves the number, the persona, the right asked for, the state and the dates.
 */
final class SolicitudRepository extends Repository
{
    use Listados;
    use Gestion;

    /** What can be asked for: key => the label of the form. */
    public const DERECHOS = [
        'acceso' => 'Ver qué datos tienen de mí',
        'rectificacion' => 'Corregir un dato mío',
        'supresion' => 'Borrar mis datos',
    ];

    /** What the owner may close a solicitud as: the word of the command => the state it leaves. */
    public const CIERRES = ['atender' => 'atendida', 'rechazar' => 'rechazada'];

    /** How many months a closed solicitud keeps the requester's e-mail and text before depurar() erases them. */
    public const CONSERVAR_MESES = 12;

    /** The months they are kept on this site: what --depurar applies and what the public forms promise. */
    public static function mesesDeConservacion(): int
    {
        return Config::entero('SOLICITUD_CONSERVAR_MESES', self::CONSERVAR_MESES);
    }

    /** How many closed solicitudes todas() lists (the pending ones are always all there). */
    public const CERRADAS_VISIBLES = 100;

    /**
     * Stores a new solicitud ('pendiente') and returns its number. The number is MAX(id) + 1, so two people asking
     * at the same moment read the same one: the whole transaction is tried again (see RetiroRepository::crear()).
     */
    public function crear(int $personaId, string $derecho, string $detalle, string $contacto, ?int $ahora = null): int
    {
        if (!isset(self::DERECHOS[$derecho])) {
            throw new \InvalidArgumentException("«{$derecho}» no es un derecho que se pueda pedir.");
        }
        $cuando = Tiempo::marca($ahora);

        return $this->db->transaccionConReintento(function () use ($personaId, $derecho, $detalle, $contacto, $cuando): int {
            $numero = $this->db->siguienteNumero('solicitudes_persona', 'id');
            $this->db->ejecutar(
                'INSERT INTO solicitudes_persona (id, persona_id, derecho, detalle, contacto, creado_en) VALUES (?, ?, ?, ?, ?, ?)',
                [$numero, $personaId, $derecho, $detalle, $contacto, $cuando]
            );

            return $numero;
        });
    }
}
