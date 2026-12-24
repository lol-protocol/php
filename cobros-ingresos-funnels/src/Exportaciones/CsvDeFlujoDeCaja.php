<?php

declare(strict_types=1);

namespace App\Exportaciones;

use App\Repositories\Cartera\FlujoDeCajaRepository;

/** El flujo de caja como CSV: nombre del archivo, encabezados y cada fila. */
final class CsvDeFlujoDeCaja
{
    public const NOMBRE = 'flujo-de-caja';
    public const CABECERA = ['Cobro esperado', 'Saldo USD', 'Boletas', 'Clientes'];

    /**
     * @param list<array{clave: string, boletas: int, clientes: int, saldo_usd: float, con_historial_usd: float}> $cubetas
     * @return list<list<string|int|float>>
     */
    public static function filas(array $cubetas): array
    {
        return array_map(
            static fn (array $c): array => [
                FlujoDeCajaRepository::ETIQUETAS_FIJAS[$c['clave']] ?? $c['clave'],
                $c['saldo_usd'],
                $c['boletas'],
                $c['clientes'],
            ],
            $cubetas
        );
    }
}
