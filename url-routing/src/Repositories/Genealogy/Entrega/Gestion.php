<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Entrega;

use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Nucleo\Tiempo;

/**
 * Revoking, erasing the old ones and what a delivery holds.
 *
 * Part of App\Repositories\Genealogy\EntregaRepository (its constants and state): it only holds the methods.
 */
trait Gestion
{
    /**
     * Ends every delivery of a persona that still works, at once (the owner sent the link to the wrong person, or the
     * key was told too widely).
     *
     * @return int how many were ended
     */
    public function revocar(int $personaId, ?int $ahora = null): int
    {
        $cuando = Tiempo::marca($ahora);

        return $this->db->ejecutar('UPDATE entregas_persona SET vence_en = ? WHERE persona_id = ? AND vence_en > ?', [$cuando, $personaId, $cuando]);
    }

    /**
     * Deletes the deliveries that expired more than $meses ago. What a row holds is only hashes, the persona's id and the
     * dates, so nothing personal goes: it is kept for a while as the record that an access was delivered, and then it has
     * no use. A delivery that still works is never touched, however old. (A persona's erasure deletes hers too: see
     * SupresionRepository.) The count is of rows the DELETE removed.
     *
     * @return int how many were deleted
     */
    public function depurar(int $meses, ?int $ahora = null): int
    {
        $ahora ??= time();
        $limite = Tiempo::marca(Tiempo::haceMeses($meses, $ahora));

        return $this->db->ejecutar('DELETE FROM entregas_persona WHERE vence_en < ?', [$limite]);
    }

    /**
     * What a persona is shown: the same as bin/persona.php acceso, in the order and the words of a page, and without
     * the internal ids that mean nothing to her (who contributed the persona, her surname group). Relatives are counts,
     * as everywhere: their names are their own data.
     *
     * @return array<string, mixed>|null null when the persona no longer exists (she was erased)
     */
    public function contenido(int $personaId): ?array
    {
        $acceso = (new SupresionRepository($this->db))->acceso($personaId);
        if ($acceso === null) {
            return null;
        }
        $p = $acceso['persona'];

        return [
            'ficha' => array_filter([
                'Nombres' => $p['nombres'],
                'Apellidos' => $p['apellidos'],
                'Sexo' => $p['sexo'],
                'Viva' => $p['viva'] === null ? 'no se ha marcado: se deduce de sus fechas' : ((bool)$p['viva'] ? 'sí' : 'no'),
                'Se agregó el' => $p['creado_en'],
                'Cambió por última vez el' => $p['actualizado_en'],
            ], static fn(mixed $v): bool => $v !== null && $v !== ''),
            'familiares' => $acceso['familiares'],
            'sucesos' => $acceso['sucesos'],
            'registros' => $acceso['registros'],
            'colecciones' => $acceso['colecciones'],
            'organizaciones' => $acceso['organizaciones'],
            'correcciones' => $acceso['correcciones'],
            'pedidos_de_retiro' => $acceso['pedidos_de_retiro'],
        ];
    }
}
