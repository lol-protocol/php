<?php

declare(strict_types=1);

namespace App\Support\Dominio\Gedcom;

/**
 * The families of an export, rebuilt from each child's (father, mother) pair, and which family each persona is a
 * spouse (FAMS) or a child (FAMC) of.
 *
 * Part of App\Support\Dominio\GedcomExporter: it only holds the method.
 */
trait Familias
{
    /**
     * @param array<int, array<string, mixed>> $porId the exported personas by id
     * @return array{0: array<string, array<string, mixed>>, 1: array<int, list<string>>, 2: array<int, string>} families, FAMS by persona, FAMC by persona
     */
    private static function familias(array $porId): array
    {
        // Families: one per distinct (father, mother) pair among the children,
        // keeping only parents that are part of the export.
        $familias = [];
        foreach ($porId as $id => $p) {
            $padre = isset($p['padre_id'], $porId[(int)$p['padre_id']]) ? (int)$p['padre_id'] : null;
            $madre = isset($p['madre_id'], $porId[(int)$p['madre_id']]) ? (int)$p['madre_id'] : null;
            if ($padre === null && $madre === null) {
                continue;
            }
            $clave = ($padre ?? 0) . '-' . ($madre ?? 0);
            $familias[$clave] ??= ['padre' => $padre, 'madre' => $madre, 'hijos' => []];
            $familias[$clave]['hijos'][] = $id;
        }
        ksort($familias);

        $numero = 0;
        $famsDe = [];
        $famcDe = [];
        foreach ($familias as $clave => $f) {
            $ref = '@F' . ++$numero . '@';
            $familias[$clave]['ref'] = $ref;
            foreach ([$f['padre'], $f['madre']] as $progenitor) {
                if ($progenitor !== null) {
                    $famsDe[$progenitor][] = $ref;
                }
            }
            foreach ($f['hijos'] as $hijo) {
                $famcDe[$hijo] = $ref;
            }
        }

        return [$familias, $famsDe, $famcDe];
    }
}
