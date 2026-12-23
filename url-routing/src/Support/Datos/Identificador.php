<?php

declare(strict_types=1);

namespace App\Support\Datos;

/**
 * Lo que se interpola en un SQL (un alias, una columna, un tipo) tiene que ser una palabra sencilla: viene del código
 * que arma la consulta, nunca de una petición, y estas comprobaciones lo hacen cumplir si un día alguien se equivoca.
 * Un valor de la petición va siempre como parámetro, nunca por aquí.
 */
final class Identificador
{
    /** Un alias de tabla: `p`, `personas_x`. */
    public static function alias(string $alias): void
    {
        if (preg_match('/^[a-z][a-z0-9_]*\z/i', $alias) !== 1) {
            throw new \InvalidArgumentException("Alias SQL inválido: {$alias}");
        }
    }

    /** Una palabra en minúsculas (un tipo, un estado); `$que` dice qué era, para el mensaje. */
    public static function palabra(string $valor, string $que): void
    {
        if (preg_match('/^[a-z][a-z0-9_]*\z/', $valor) !== 1) {
            throw new \InvalidArgumentException("Valor SQL inválido para {$que}: {$valor}");
        }
    }

    /** Una columna, con o sin el alias de su tabla: `id`, `p.id`. */
    public static function columna(string $columna): void
    {
        if (preg_match('/^(?:[a-z][a-z0-9_]*\.)?[a-z][a-z0-9_]*\z/i', $columna) !== 1) {
            throw new \InvalidArgumentException("Columna SQL inválida: {$columna}");
        }
    }
}
