<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Exclusion;

/**
 * The checks on what a request brings, and the date it is stamped with.
 *
 * Part of App\Repositories\Genealogy\ExclusionRepository (its constants and state): it only holds the methods.
 */
trait Validacion
{
    /**
     * A text that enters the table: valid UTF-8, trimmed, not empty, not longer than $max and with no control
     * characters (a line break is allowed only in free text, the proof). The same rule as personas-especiales/ (Texto).
     *
     * @throws \InvalidArgumentException
     */
    private static function limpio(string $valor, string $campo, int $max, bool $permiteSaltos = false): string
    {
        if (!mb_check_encoding($valor, 'UTF-8')) {
            throw new \InvalidArgumentException("El campo {$campo} no es UTF-8 válido.");
        }
        // Only real spaces: PHP's trim() would also drop a trailing NUL, which is a control character to refuse.
        $limpio = trim($valor, " \t\n\r\x0B");
        if ($limpio === '') {
            throw new \InvalidArgumentException("El campo {$campo} no puede estar vacío.");
        }
        if (mb_strlen($limpio, 'UTF-8') > $max) {
            throw new \InvalidArgumentException("El campo {$campo} pasa de {$max} caracteres.");
        }
        if (preg_match($permiteSaltos ? '/[^\P{Cc}\n\r\t]/u' : '/\p{Cc}/u', $limpio) === 1) {
            throw new \InvalidArgumentException("El campo {$campo} tiene caracteres de control.");
        }

        return $limpio;
    }

    /**
     * @param list<string> $lista
     * @throws \InvalidArgumentException
     */
    private static function deLaLista(string $valor, array $lista, string $campo): void
    {
        if (!in_array($valor, $lista, true)) {
            throw new \InvalidArgumentException("El campo {$campo} no está en la lista cerrada.");
        }
    }

    /** A unix time ($ahora, else now) as the TIMESTAMP text every column of this repository holds. */
    private static function fecha(?int $ahora = null): string
    {
        return date('Y-m-d H:i:s', $ahora ?? time());
    }
}
