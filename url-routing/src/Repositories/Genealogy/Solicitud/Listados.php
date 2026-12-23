<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Solicitud;

use App\Support\Nucleo\Tiempo;

/**
 * The requests the owner reviews and one request in detail.
 *
 * Part of App\Repositories\Genealogy\SolicitudRepository (its constants and state): it only holds the methods.
 */
trait Listados
{
    /**
     * What every notice says of a solicitud, typed: which one, about whom, what it asks for and since when.
     *
     * @param array<string, mixed> $fila
     * @return array{id: int, persona_id: int, derecho: string, creado_en: string}
     */
    private static function resumen(array $fila): array
    {
        return [
            'id' => (int)$fila['id'],
            'persona_id' => (int)$fila['persona_id'],
            'derecho' => (string)$fila['derecho'],
            'creado_en' => (string)$fila['creado_en'],
        ];
    }

    /** How many solicitudes about this persona are waiting for the owner: one with many is not asked about again. */
    public function pendientesDe(int $personaId): int
    {
        return (int)$this->db->fetchValue(
            "SELECT COUNT(*) FROM solicitudes_persona WHERE persona_id = ? AND estado = 'pendiente'",
            [$personaId]
        );
    }

    /**
     * The solicitudes still waiting for the owner, oldest first, with the whole hours each has waited. Nothing about
     * who asked or what they wrote: this is what a cron job mails.
     *
     * @return list<array{id: int, persona_id: int, derecho: string, creado_en: string, horas: int}>
     */
    public function pendientes(?int $ahora = null): array
    {
        $ahora ??= time();

        return array_map(static fn(array $f): array => self::resumen($f) + [
            'horas' => Tiempo::horasDesde((string)$f['creado_en'], $ahora),
        ], $this->db->fetchAll("SELECT id, persona_id, derecho, creado_en FROM solicitudes_persona WHERE estado = 'pendiente' ORDER BY creado_en, id"));
    }

    /**
     * Every solicitud still pending, then the $cerradas most recent closed ones (the newest first), in full: for the
     * owner's panel (/0/4/), who needs the e-mail and the text to answer. The closed ones are capped because nothing
     * ever removes them but depurar(), which blanks their data and keeps the row.
     *
     * @return list<array<string, mixed>>
     */
    public function todas(int $cerradas = self::CERRADAS_VISIBLES): array
    {
        return [
            ...$this->db->fetchAll("SELECT * FROM solicitudes_persona WHERE estado = 'pendiente' ORDER BY creado_en DESC, id DESC"),
            ...$this->db->fetchAll("SELECT * FROM solicitudes_persona WHERE estado <> 'pendiente' ORDER BY creado_en DESC, id DESC LIMIT " . max(0, $cerradas)),
        ];
    }

    /**
     * One solicitud in full, for the owner who has to answer it (the e-mail and the text included).
     *
     * @return array<string, mixed>|null
     */
    public function ver(int $numero): ?array
    {
        return $this->db->fetchOne('SELECT * FROM solicitudes_persona WHERE id = ?', [$numero]);
    }
}
