<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Solicitud;

/**
 * Announcing the new ones, closing a request and erasing the old ones.
 *
 * Part of App\Repositories\Genealogy\SolicitudRepository (its constants and state): it only holds the methods.
 */
trait Gestion
{
    /**
     * Claims the solicitudes nobody has been told about yet (still pending: one the owner already closed needs no alert)
     * and stamps each with avisada_en, oldest first. The claim is the stamp: the UPDATE only takes a row whose avisada_en
     * is still empty and the count of rows it changed decides, so two runs that overlap never announce the same solicitud
     * twice (the same guard as RetiroRepository::avisarNuevos()). Nothing about who asked or what they wrote: this is what
     * a cron job mails.
     *
     * @return list<array{id: int, persona_id: int, derecho: string, creado_en: string}>
     */
    public function avisarNuevas(?int $ahora = null): array
    {
        return $this->db->transaction(function () use ($ahora): array {
            $filas = $this->db->fetchAll(
                "SELECT id, persona_id, derecho, creado_en FROM solicitudes_persona
                  WHERE avisada_en IS NULL AND estado = 'pendiente' ORDER BY creado_en, id"
            );
            $nuevas = [];
            foreach ($filas as $fila) {
                if ($this->db->execute('UPDATE solicitudes_persona SET avisada_en = ? WHERE id = ? AND avisada_en IS NULL', [date('Y-m-d H:i:s', $ahora ?? time()), $fila['id']]) === 1) {
                    $nuevas[] = [
                        'id' => (int)$fila['id'],
                        'persona_id' => (int)$fila['persona_id'],
                        'derecho' => (string)$fila['derecho'],
                        'creado_en' => (string)$fila['creado_en'],
                    ];
                }
            }

            return $nuevas;
        });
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
            [self::CIERRES[$cierre], date('Y-m-d H:i:s', $ahora ?? time()), $nota, $numero]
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
        $limite = date('Y-m-d H:i:s', strtotime("-{$meses} months", $ahora) ?: 0);
        $borradas = [];

        $candidatas = $this->db->fetchAll(
            "SELECT id FROM solicitudes_persona WHERE estado <> 'pendiente' AND depurado_en IS NULL AND cerrada_en < ? ORDER BY id",
            [$limite]
        );
        foreach ($candidatas as $fila) {
            $cambiadas = $this->db->execute(
                "UPDATE solicitudes_persona SET contacto = '', detalle = '', nota = NULL, depurado_en = ? WHERE id = ? AND depurado_en IS NULL",
                [date('Y-m-d H:i:s', $ahora), (int)$fila['id']]
            );
            if ($cambiadas === 1) {
                $borradas[] = (int)$fila['id'];
            }
        }

        return $borradas;
    }
}
