<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Genealogy\Lugar\Listas;
use App\Repositories\Repository;
use App\Support\Privacidad;

/**
 * Places are addressed by their code path ("mx/jal/gdl"). Queries about a
 * place include everything below it: a country's personas include those
 * born in any of its regions and cities.
 */
final class LugarRepository extends Repository
{
    use Listas;

    /** @param list<string> $codes */
    public static function ruta(array $codes): string
    {
        return implode('/', array_map('strtolower', $codes));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $ruta): ?array
    {
        return $this->db->fetchOne(
            'SELECT ruta, padre_ruta, codigo, nombre, nivel FROM lugares WHERE ruta = ?',
            [$ruta]
        );
    }

    /** @return list<array> from the country down to the place itself */
    public function jerarquia(string $ruta): array
    {
        $prefijos = [];
        $partes = explode('/', $ruta);
        for ($i = 1, $n = count($partes); $i <= $n; $i++) {
            $prefijos[] = implode('/', array_slice($partes, 0, $i));
        }

        $marcas = implode(', ', array_fill(0, count($prefijos), '?'));
        return $this->db->fetchAll(
            "SELECT ruta, nombre, nivel FROM lugares WHERE ruta IN ({$marcas}) ORDER BY nivel",
            $prefijos
        );
    }

    /** @return list<array> */
    public function hijos(string $ruta): array
    {
        return $this->db->fetchAll(
            'SELECT ruta, nombre FROM lugares WHERE padre_ruta = ? ORDER BY nombre',
            [$ruta]
        );
    }
}
