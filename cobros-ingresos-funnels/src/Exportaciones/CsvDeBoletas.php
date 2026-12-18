<?php

declare(strict_types=1);

namespace App\Exportaciones;

use App\Vista\CeldaNumerica;
use App\Vista\Etiquetas;
use Generator;

/** Los cobros (boletas) como CSV: nombre del archivo, encabezados y cada fila. */
final class CsvDeBoletas
{
    public const NOMBRE = 'cobros';
    public const CABECERA = ['ID', 'Cliente ID', 'Cliente', 'Concepto', 'Moneda', 'Monto', 'Pagado', 'Saldo', 'Emisión', 'Vencimiento', 'Estado'];

    /**
     * Cada boleta como una fila de CSV. Los montos van como numeros (no como texto), con los decimales
     * de su moneda (CeldaNumerica): una planilla los trata como numeros, y el escritor neutraliza como formula solo el texto.
     *
     * @param iterable<array<string, mixed>> $boletas
     * @return Generator<int, list<string|int|float|CeldaNumerica|null>>
     */
    public static function filas(iterable $boletas): Generator
    {
        foreach ($boletas as $b) {
            yield [
                (int) $b['id'],
                (int) $b['cliente_id'],
                $b['cliente'],
                $b['concepto'],
                $b['moneda_codigo'],
                CeldaNumerica::monto((float) $b['monto'], $b['moneda_codigo']),
                CeldaNumerica::monto((float) $b['pagado'], $b['moneda_codigo']),
                CeldaNumerica::monto((float) $b['saldo'], $b['moneda_codigo']),
                $b['fecha_emision'],
                $b['fecha_vencimiento'],
                Etiquetas::estadoBoleta($b['estado']),
            ];
        }
    }
}
