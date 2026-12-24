<?php

declare(strict_types=1);

namespace App\Exportaciones;

use App\Repositories\Catalogos\HistorialDeTasasRepository;
use App\Vista\CeldaNumerica;
use Generator;

/**
 * Las tasas de cambio como CSV (`?page=tasas-csv`): el resumen de todas las monedas o el historial de una, con
 * nombre del archivo, encabezados y cada fila. Las tasas van como numeros con sus decimales (ocho el valor en
 * dolares, que es como se guarda, seis las unidades por dolar), y la fecha de una tasa de ejemplo como «de
 * ejemplo», igual que en la pantalla.
 */
final class CsvDeTasas
{
    public const NOMBRE_DEL_RESUMEN = 'tasas-de-cambio';
    /** El historial de una moneda se llama asi mas su codigo (una clave del catalogo, nunca texto de la URL). */
    public const NOMBRE_DEL_HISTORIAL = 'tasas-de-cambio-';
    public const CABECERA_DEL_RESUMEN = ['Moneda', 'Nombre', 'Valor en USD', '1 USD =', 'Cotización', 'Cambio en ' . HistorialDeTasasRepository::DIAS_DEL_RESUMEN . ' días (%)'];
    public const CABECERA_DEL_HISTORIAL = ['Cotización', 'Valor en USD', '1 USD =', 'Cambio (%)', 'Fuente', 'Registrada'];

    /**
     * @param list<array{codigo: string, nombre: string, tasa_a_usd: string, cotizada_en: ?string, tasa_antes: ?string}> $filas
     * @return Generator<int, list<string|CeldaNumerica|null>>
     */
    public static function filasDelResumen(array $filas): Generator
    {
        foreach ($filas as $f) {
            yield [$f['codigo'], $f['nombre'], ...self::tasaEnCeldas($f['tasa_a_usd'], $f['tasa_antes']), self::cotizacion($f['cotizada_en'])];
        }
    }

    /**
     * @param iterable<array<string, mixed>> $filas
     * @return Generator<int, list<string|CeldaNumerica|null>>
     */
    public static function filasDelHistorial(iterable $filas): Generator
    {
        foreach ($filas as $f) {
            [$valor, $unidades, $cambio] = self::tasaEnCeldas((string) $f['tasa_a_usd'], $f['tasa_anterior'] === null ? null : (string) $f['tasa_anterior']);
            yield [
                self::cotizacion($f['cotizada_en'] === null ? null : (string) $f['cotizada_en']),
                $valor,
                $unidades,
                $cambio,
                $f['fuente'] === null ? null : (string) $f['fuente'],
                substr((string) $f['registrada_en'], 0, 16),
            ];
        }
    }

    /**
     * El valor en dolares, las unidades por dolar y el cambio frente a $anterior (null si no hay con que comparar).
     *
     * @return array{0: CeldaNumerica, 1: ?CeldaNumerica, 2: ?CeldaNumerica}
     */
    private static function tasaEnCeldas(string $tasa, ?string $anterior): array
    {
        $valor = (float) $tasa;
        $cambio = $anterior === null ? null : variacion_pct($valor, (float) $anterior);

        return [
            new CeldaNumerica($valor, 8),
            $valor > 0.0 ? new CeldaNumerica(1 / $valor, 6) : null,
            $cambio === null ? null : new CeldaNumerica($cambio, 2),
        ];
    }

    /** La fecha de la cotizacion hasta el minuto, o «de ejemplo» si nadie actualizo todavia esa tasa. */
    private static function cotizacion(?string $cotizadaEn): string
    {
        return $cotizadaEn === null ? 'de ejemplo' : substr($cotizadaEn, 0, 16);
    }
}
