<?php

declare(strict_types=1);

namespace App\Exportaciones;

use App\Vista\CeldaNumerica;
use Generator;

/** Las notas de crédito como CSV (`?page=notas-csv`): nombre del archivo, encabezados y cada fila. */
final class CsvDeNotasDeCredito
{
    public const NOMBRE = 'notas-de-credito';
    public const CABECERA = ['ID', 'Emitida', 'Cliente ID', 'Cliente', 'Boleta', 'Motivo', 'Moneda', 'Monto', 'Estado', 'Devuelta el'];

    /**
     * Cada nota como una fila de CSV: el monto va como numero (no como texto), con los decimales de su
     * moneda (CeldaNumerica), y el dia de la devolucion vacio mientras la nota siga pendiente.
     *
     * @param iterable<array<string, mixed>> $notas
     * @return Generator<int, list<string|int|float|CeldaNumerica|null>>
     */
    public static function filas(iterable $notas): Generator
    {
        foreach ($notas as $n) {
            yield [
                (int) $n['id'],
                $n['fecha'],
                (int) $n['cliente_id'],
                $n['cliente'],
                (int) $n['boleta_id'],
                $n['motivo'],
                $n['moneda_codigo'],
                CeldaNumerica::monto((float) $n['monto'], $n['moneda_codigo']),
                $n['fecha_devolucion'] === null ? 'Pendiente' : 'Devuelta',
                $n['fecha_devolucion'],
            ];
        }
    }
}
