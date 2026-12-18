<?php

declare(strict_types=1);

namespace App\Exportaciones;

/** La conversión por cohorte como CSV: nombre del archivo, encabezados y cada fila. */
final class CsvDeCohortes
{
    public const NOMBRE = 'cohortes-de-conversion';
    public const CABECERA = ['Cohorte', 'Visitantes', 'Mismo mes', 'En 1 mes', 'En 2 meses', 'En 3 meses', 'Meses cerrados'];

    /**
     * @param array<int, array<string, mixed>> $cohortes las filas de FunnelRepository::cohortes()
     * @return list<list<string|int>>
     */
    public static function filas(array $cohortes): array
    {
        return array_values(array_map(
            static fn (array $f): array => [
                (string) $f['cohorte'], (int) $f['total'], (int) $f['m0'], (int) $f['m1'], (int) $f['m2'], (int) $f['m3'], (int) $f['meses_cerrados'],
            ],
            $cohortes
        ));
    }
}
