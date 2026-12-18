<?php

declare(strict_types=1);

namespace App\Exportaciones;

use App\Vista\CeldaNumerica;
use App\Vista\Etiquetas;
use Generator;

/** Los pagos como CSV (`?page=pagos-csv`): nombre del archivo, encabezados y cada fila. */
final class CsvDePagos
{
    public const NOMBRE = 'pagos';
    public const CABECERA = ['ID', 'Fecha', 'Cliente ID', 'Cliente', 'Boleta', 'Método', 'Moneda', 'Monto', 'Anulado'];

    /**
     * Cada pago como una fila de CSV: el monto va como numero (no como texto), con los decimales de su
     * moneda (CeldaNumerica), y la boleta vacia si es un anticipo.
     *
     * @param iterable<array<string, mixed>> $pagos
     * @return Generator<int, list<string|int|float|CeldaNumerica|null>>
     */
    public static function filas(iterable $pagos): Generator
    {
        foreach ($pagos as $p) {
            yield [
                (int) $p['id'],
                $p['fecha_pago'],
                (int) $p['cliente_id'],
                $p['cliente'],
                $p['boleta_id'] === null ? null : (int) $p['boleta_id'],
                Etiquetas::metodoPago($p['metodo']),
                $p['moneda_codigo'],
                CeldaNumerica::monto((float) $p['monto'], $p['moneda_codigo']),
                $p['anulada'] ? 'Sí' : 'No',
            ];
        }
    }
}
