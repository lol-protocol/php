<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Un método de Exclusiones. */
trait RetiradoDeExclusiones
{
    /**
     * @deprecated desde 2026-11-15: los programas de `bin/` filtran de a uno con {@see contiene()}, en streaming; este
     *             método carga toda la lista en memoria. Se conserva como referencia y por sus pruebas.
     *
     * @param list<array<string, mixed>> $perfiles
     * @return array{perfiles: list<array<string, mixed>>, excluidos: int}
     */
    public function filtrar(array $perfiles): array
    {
        $quedan = [];
        foreach ($perfiles as $p) {
            if (!$this->contiene($p)) {
                $quedan[] = $p;
            }
        }
        return ['perfiles' => $quedan, 'excluidos' => count($perfiles) - count($quedan)];
    }
}
