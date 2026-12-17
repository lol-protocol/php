<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

/** Cómo se lee la query de un pedido y la paginación que se devuelve. */
final class Consulta
{
    /**
     * Un parámetro de la query como texto. Si falta, o viene como lista (?scope[]=x) o como cualquier cosa que no sea un
     * texto, vale $defecto: así un parámetro mal formado no revienta con un TypeError (500) más abajo. Todo endpoint lee
     * la query por acá, no indexando la superglobal de la query a mano.
     *
     * @param array<string,mixed> $query
     */
    public static function texto(array $query, string $clave, string $defecto = ''): string
    {
        $valor = $query[$clave] ?? null;
        return is_string($valor) ? $valor : $defecto;
    }

    /**
     * Un parámetro de la query como entero. Si falta o no es un texto/número (una lista, p. ej.), vale $defecto, en vez
     * de que (int) de una lista dé 1 sin avisar.
     *
     * @param array<string,mixed> $query
     */
    public static function entero(array $query, string $clave, int $defecto): int
    {
        $valor = $query[$clave] ?? null;
        return is_string($valor) || is_int($valor) ? (int) $valor : $defecto;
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
