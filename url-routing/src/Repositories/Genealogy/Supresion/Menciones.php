<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Supresion;

use App\Repositories\Repository;

/**
 * Rows of free text that contain a person's name, to read by hand: a description or a title can name someone without
 * being linked to her. Looks for the whole name, for all the given names with the first surname and for the first
 * given name with the first surname, ignoring case and accents. It is a net with holes (a nickname, a "Quintana
 * Soto, Rosa", a misspelling), so it narrows what a person reads, it does not replace reading. Nothing is changed.
 * Part of SupresionRepository.
 */
final class Menciones extends Repository
{
    /** How many ids are listed per place; the count says if there are more. */
    private const MAX_IDS = 25;

    /** Shortest pattern worth searching: below this almost every row would match. */
    private const MIN_LARGO_DEL_PATRON = 7;

    /** Where a name can hide: table, column and an extra condition. */
    private const LUGARES = [
        ['sucesos', 'descripcion', ''],
        ['registros', 'titulo', ''],
        ['registros', 'fuente', ''],
        ['colecciones', 'nombre', ''],
        ['colecciones', 'descripcion', ''],
        ['grupos', 'descripcion', ''],
        ['pedidos_retiro', 'detalle', ' AND depurado_en IS NULL'],
    ];

    /**
     * @return array<string, array{total: int, ids: list<int>}> "table.column" => where it appears
     */
    public function de(string $nombres, string $apellidos): array
    {
        $patrones = $this->patrones($nombres, $apellidos);
        if ($patrones === []) {
            return [];
        }

        $hallazgos = [];
        foreach (self::LUGARES as [$tabla, $columna, $condicionExtra]) {
            $coincide = implode(' OR ', array_fill(0, count($patrones), self::sinAcentos("COALESCE({$columna}, '')") . self::LIKE_ESCAPED));
            $filas = $this->db->fetchAll("SELECT id FROM {$tabla} WHERE ({$coincide}){$condicionExtra} ORDER BY id", $patrones);
            if ($filas !== []) {
                $hallazgos["{$tabla}.{$columna}"] = [
                    'total' => count($filas),
                    'ids' => array_map('intval', array_slice(array_column($filas, 'id'), 0, self::MAX_IDS)),
                ];
            }
        }

        return $hallazgos;
    }

    /** @return list<string> the LIKE patterns to try, without repeats and without the ones too short to mean anything */
    private function patrones(string $nombres, string $apellidos): array
    {
        $primerNombre = explode(' ', trim($nombres))[0];
        $primerApellido = explode(' ', trim($apellidos))[0];

        return array_values(array_unique(array_filter([
            self::patron(trim("{$nombres} {$apellidos}")),
            self::patron(trim("{$nombres} {$primerApellido}")),
            self::patron(trim("{$primerNombre} {$primerApellido}")),
        ], static fn(string $patron): bool => mb_strlen($patron) >= self::MIN_LARGO_DEL_PATRON)));
    }
}
