<?php

declare(strict_types=1);

namespace PortadasSvg\Apoyo;

/** Unir las partes de un rótulo («Editorial · Colección · Vol. 2») sin dejar huecos por las que vienen vacías. */
final class Partes
{
    /** Lo que separa las partes de un rótulo. */
    public const SEPARADOR = ' · ';

    /**
     * Las partes que no están vacías, unidas con « · » (o con `$separador`).
     *
     * @param list<string> $partes
     */
    public static function unir(array $partes, string $separador = self::SEPARADOR): string
    {
        return implode($separador, array_filter($partes, static fn (string $parte): bool => $parte !== ''));
    }
}
