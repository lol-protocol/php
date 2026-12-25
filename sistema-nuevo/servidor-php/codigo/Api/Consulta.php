<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

/** Cómo se lee la query de un pedido y la paginación que se devuelve. */
final class Consulta
{
    /** Ninguna página, tamaño ni edad se acerca a este número: de acá en más es un pedido mal formado. */
    private const ENTERO_TOPE = 1_000_000_000;

    /**
     * Un parámetro de la query (o un campo del cuerpo JSON) como texto. Si falta, o viene como lista (?scope[]=x) o como
     * cualquier cosa que no sea un texto en UTF-8 (?search=%FF, que PostgreSQL rechaza), vale $defecto: así un parámetro
     * mal formado no revienta (500) más abajo. Todo endpoint lee
     * la query por acá, no indexando la superglobal de la query a mano.
     *
     * @param array<array-key,mixed> $query
     */
    public static function texto(array $query, string $clave, string $defecto = ''): string
    {
        $valor = $query[$clave] ?? null;
        return is_string($valor) && mb_check_encoding($valor, 'UTF-8') ? str_replace("\0", '', $valor) : $defecto;
    }

    /**
     * Un parámetro de la query como entero. Si falta, no es un número (una lista, un texto, un campo de edad vacío) o
     * se va de rango, vale $defecto: (int) daba 1 con una lista y 0 con «» o «abc», y un número enorme desbordaba el OFFSET.
     *
     * @param array<string,mixed> $query
     */
    public static function entero(array $query, string $clave, int $defecto): int
    {
        $valor = $query[$clave] ?? null;
        return is_numeric($valor) && abs((float) $valor) < self::ENTERO_TOPE ? (int) $valor : $defecto;
    }

    /** @return array{total:int,page:int,per_page:int,total_pages:int} Forma común de paginación de /api/users y /api/timeline. */
    public static function paginacion(int $total, int $page, int $perPage): array
    {
        return [
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $perPage > 0 ? (int) ceil($total / $perPage) : 0,
        ];
    }
}
