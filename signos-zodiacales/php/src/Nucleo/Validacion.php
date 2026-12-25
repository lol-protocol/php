<?php

declare(strict_types=1);

namespace SignosZodiacales\Nucleo;

use InvalidArgumentException;

/** Las comprobaciones de las entradas que comparten las consultas: cada una lanza la misma excepción con el mismo mensaje. Uso interno: la API es Zodiaco. */
final class Validacion
{
    /** @param list<string> $validos */
    public static function exigirUnoDe(string $nombre, string $valor, array $validos): void
    {
        if (!in_array($valor, $validos, true)) {
            throw new InvalidArgumentException("$nombre debe ser uno de " . implode(', ', $validos) . ", no '$valor'");
        }
    }

    /** @param array<string, mixed> $porIdioma un array con una entrada por idioma */
    public static function exigirIdioma(string $idioma, array $porIdioma): void
    {
        if (!isset($porIdioma[$idioma])) {
            throw new InvalidArgumentException("idioma desconocido: '$idioma'");
        }
    }
}
