<?php

declare(strict_types=1);

namespace App\Exportaciones;

use Generator;

/** La cobranza como CSV: nombre del archivo, encabezados y cada fila. */
final class CsvDeCobranza
{
    public const NOMBRE = 'cobranza';
    public const CABECERA = ['Cliente ID', 'Cliente', 'Email', 'País', 'Ciudad', 'Boletas', 'Saldo USD', 'Vencido USD', 'Días de la boleta más vencida'];

    /**
     * Cada cliente como una fila de CSV: los montos van como decimales y los dias como
     * entero (cero o negativo = no tiene nada vencido; sigue siendo un numero, no una formula).
     *
     * @param iterable<array<string, mixed>> $clientes
     * @return Generator<int, list<string|int|float|null>>
     */
    public static function filas(iterable $clientes): Generator
    {
        foreach ($clientes as $c) {
            yield [
                (int) $c['cliente_id'],
                $c['nombre'],
                $c['anonimizado_en'] === null ? $c['email'] : '',   // como la pantalla: el de un anonimizado no existe
                $c['pais'],
                $c['ciudad'],
                (int) $c['boletas'],
                (float) $c['saldo_usd'],
                (float) $c['vencido_usd'],
                max(0, (int) $c['dias_mayor_vencimiento']),   // sin nada vencido es 0 («Al día» en la pantalla), no un negativo
            ];
        }
    }
}
