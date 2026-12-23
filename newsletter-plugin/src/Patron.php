<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Lo que un patrón (expresión regular) encuentra en un texto, en las formas que usan los demás helpers. */
final class Patron
{
    /**
     * Cada coincidencia de un patrón (o de uno de sus grupos) con su posición de byte.
     * @return list<array{string,int}> [texto, posición]
     */
    public static function coincidencias(string $patron, string $texto, int $grupo = 0): array
    {
        if (!preg_match_all($patron, $texto, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }
        return array_map(static fn (array $c): array => [$c[$grupo][0], $c[$grupo][1]], $m);
    }

    /** El grupo 1 de la primera coincidencia, o null si no hay ninguna. */
    public static function primera(string $patron, string $texto): ?string
    {
        return self::coincidencias($patron, $texto, 1)[0][0] ?? null;
    }

    /**
     * El grupo 1 de cada coincidencia como número, en orden y con los repetidos.
     * @return list<int>
     */
    public static function numeros(string $patron, string $texto): array
    {
        return array_map(static fn (array $c): int => (int) $c[0], self::coincidencias($patron, $texto, 1));
    }

    /**
     * El grupo 1 de cada coincidencia, en orden y sin repetidos.
     * @return list<string>
     */
    public static function unicos(string $patron, string $texto): array
    {
        return array_values(array_unique(array_column(self::coincidencias($patron, $texto, 1), 0)));
    }
}
