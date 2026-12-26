<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

use App\Repositories\Repository;
use App\Support\Datos\Database;
use App\Support\Nucleo\Tiempo;
use App\Support\Privacidad;

/**
 * The two things the owner's tool writes down about a persona: that she was erased (supresiones_persona) and that a
 * field of her ficha was corrected (rectificaciones_persona). Never a name or a value. Part of SupresionRepository.
 *
 * Erasing a persona (suprimir()) removes, and leaves the rest of the data in the database untouched:
 *
 *  - her events where she is the only participant go, with their links to records; the ones shared with
 *    other people stay (they are also the others' data) with her taken off;
 *  - her family links, her place in colecciones and organizaciones and the ids that used to redirect to her go;
 *  - her children keep their rows and lose the link to her as their padre or madre;
 *  - her row goes.
 *
 *
 * What stays is supresiones_persona: her id, when, the pedido that asked for it and a count of the rows removed
 * (no name), enough to prove it was done and to do it again after restoring an old backup (reaplicar()).
 *
 */
final class Constancias extends Repository
{
    private readonly Requisitos $requisitos;
    private readonly Borrado $borrado;

    public function __construct(Database $db, ?Privacidad $privacidad = null)
    {
        parent::__construct($db, $privacidad);
        $this->requisitos = new Requisitos($db, $this->privacidad);
        $this->borrado = new Borrado($db, $this->privacidad);
    }

    /**
     * Removes a persona, in one transaction, and records it.
     *
     * @param int|null $pedido the pedido de retiro that asked for it, for the record
     * @return array<string, int> what was removed (see Borrado::resumen())
     * @throws \DomainException when there is no such persona or no such pedido
     */
    public function suprimir(int $id, ?int $pedido): array
    {
        return $this->db->transaccion(function () use ($id, $pedido): array {
            $this->requisitos->exigirPersona($id);
            $this->requisitos->exigirPedidoSobre($id, $pedido);

            $resumen = $this->borrado->borrar($id);
            $this->db->insertar('supresiones_persona', [
                'id' => $id,
                'suprimida_en' => Tiempo::marca(),
                'pedido_id' => $pedido,
                'resumen' => json_encode($resumen, JSON_THROW_ON_ERROR),
            ]);

            return $resumen;
        });
    }

    /**
     * Records that a field of a persona's ficha was corrected by hand: which persona, when, which field
     * ('tabla.columna') and the pedido that asked for it. Never the old or the new value.
     *
     * @param string $que 'tabla.columna', lowercase letters and underscores
     * @param int|null $pedido the pedido de retiro that asked for it, for the record
     * @return int the number of the record
     * @throws \DomainException when there is no such persona or pedido, or $que is not 'tabla.columna'
     */
    public function rectificar(int $id, string $que, ?int $pedido): int
    {
        if (preg_match('/^[a-z_]+\.[a-z_]+\z/', $que) !== 1) {
            throw new \DomainException("«{$que}» no es una tabla.columna (por ejemplo personas.apellidos).");
        }

        return $this->db->transaccionConReintento(function () use ($id, $que, $pedido): int {
            $this->requisitos->exigirPersona($id);
            $this->requisitos->exigirPedidoSobre($id, $pedido);

            $numero = $this->db->siguienteNumero('rectificaciones_persona', 'id');
            $this->db->insertar('rectificaciones_persona', [
                'id' => $numero,
                'persona_id' => $id,
                'corregida_en' => Tiempo::marca(),
                'que' => $que,
                'pedido_id' => $pedido,
            ]);

            return $numero;
        });
    }
}
