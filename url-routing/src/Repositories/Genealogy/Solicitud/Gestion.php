<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Solicitud;

use App\Repositories\Base\AvisoUnico;
use App\Support\Nucleo\Tiempo;

/**
 * Announcing the new ones, closing a request and erasing the old ones.
 *
 * Part of App\Repositories\Genealogy\SolicitudRepository (its constants and state): it only holds the methods.
 */
trait Gestion
{
    use AvisoUnico;

    /**
     * Claims the solicitudes nobody has been told about yet (still pending: one the owner already closed needs no alert)
     * and stamps each with avisada_en, oldest first, so that none is announced twice (see AvisoUnico). Nothing about who
     * asked or what they wrote: this is what a cron job mails.
     *
     * @return list<array{id: int, persona_id: int, derecho: string, creado_en: string}>
     */
    public function avisarNuevas(?int $ahora = null): array
    {
        return array_map(self::resumen(...), $this->reclamarSinAvisar(
            'solicitudes_persona',
            'avisada_en',
            "SELECT id, persona_id, derecho, creado_en FROM solicitudes_persona
              WHERE avisada_en IS NULL AND estado = 'pendiente' ORDER BY creado_en, id",
            $ahora
        ));
    }

    /**
     * Closes a pending solicitud. False when there is none with that number, or it was closed already (a closed one is
     * never re-opened or re-worded: the first answer stays).
     *
     * @param string $cierre a CIERRES key
     */
    public function cerrar(int $numero, string $cierre, ?string $nota, ?int $ahora = null): bool
    {
        if (!isset(self::CIERRES[$cierre])) {
            throw new \InvalidArgumentException("«{$cierre}» no es un cierre.");
        }

        return $this->db->execute(
            "UPDATE solicitudes_persona SET estado = ?, cerrada_en = ?, nota = ? WHERE id = ? AND estado = 'pendiente'",
            [self::CIERRES[$cierre], Tiempo::marca($ahora), $nota, $numero]
        ) === 1;
    }

    /**
     * Erases the e-mail, the text and the note of the solicitudes closed more than $meses ago (once each: depurado_en),
     * and keeps the rest. The guard is in the UPDATE and each row is counted, so two runs at the same time do not
     * report the same ones twice.
     *
     * @return list<int> the numbers it erased
     */
    public function depurar(int $meses, ?int $ahora = null): array
    {
        $ahora ??= time();
        $limite = Tiempo::marca(Tiempo::haceMeses($meses, $ahora));
        $borradas = [];

        $candidatas = $this->db->fetchAll(
            "SELECT id FROM solicitudes_persona WHERE estado <> 'pendiente' AND depurado_en IS NULL AND cerrada_en < ? ORDER BY id",
            [$limite]
        );
        foreach ($candidatas as $fila) {
            $cambiadas = $this->db->execute(
                "UPDATE solicitudes_persona SET contacto = '', detalle = '', nota = NULL, depurado_en = ? WHERE id = ? AND depurado_en IS NULL",
                [Tiempo::marca($ahora), (int)$fila['id']]
            );
            if ($cambiadas === 1) {
                $borradas[] = (int)$fila['id'];
            }
        }

        return $borradas;
    }
}
