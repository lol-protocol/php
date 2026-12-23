<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

/**
 * What SupresionRepository only reads: what the site holds about a persona, whether she is hidden, the draft to
 * answer her, what erasing her would remove and where free text names her. Nothing here changes data.
 *
 * Part of App\Repositories\Genealogy\SupresionRepository (its $acceso, $resumenLegible, $borrado and $menciones): it only holds the methods.
 */
trait Lecturas
{
    /** @return array<string, mixed>|null everything the site holds about her (see AccesoPersona); null when there is no such persona */
    public function acceso(int $id): ?array
    {
        return $this->acceso->de($id);
    }

    /** Whether a visitor is shown the persona as hidden (alive, private or withdrawn). */
    public function oculta(int $id): bool
    {
        return $this->acceso->oculta($id);
    }

    /** @return string|null a draft of what to tell her (see ResumenLegible); null when there is no such persona */
    public function resumenLegible(int $id): ?string
    {
        return $this->resumenLegible->de($id);
    }

    /** @return array<string, int> what suprimir() would remove (what => how many rows), without changing anything */
    public function resumen(int $id): array
    {
        return $this->borrado->resumen($id);
    }

    /** @return array<string, array{total: int, ids: list<int>}> where free text names her ("table.column" => where), to read by hand (see Menciones) */
    public function menciones(string $nombres, string $apellidos): array
    {
        return $this->menciones->de($nombres, $apellidos);
    }
}
