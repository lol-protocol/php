<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

/**
 * What may be interpolated into the SQL that Privacidad builds. Everything that goes in comes from a caller (an
 * alias, a type of event), never from a request, and still has to be a plain word.
 */
final class Sql
{
    /** @throws \InvalidArgumentException when $alias is not a plain SQL identifier */
    public static function alias(string $alias): void
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/i', $alias) !== 1) {
            throw new \InvalidArgumentException("Alias SQL inválido: {$alias}");
        }
    }

    /** @throws \InvalidArgumentException when $valor is not a plain lowercase word */
    public static function palabra(string $valor, string $que): void
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $valor) !== 1) {
            throw new \InvalidArgumentException("Valor SQL inválido para {$que}: {$valor}");
        }
    }
}
