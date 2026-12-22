<?php

declare(strict_types=1);

namespace App\Respaldo;

/**
 * Lo que se dice del peso de un respaldo: como se escribe ("1.5 MB") y cuando un respaldo nuevo pesa tan
 * poco respecto del anterior que pide atencion (puede ser una base vacia o rota que "respalda" bien lo que no
 * tiene). Salio de RespaldoDeLaBase, que conserva tamanio() y FRACCION_MINIMA.
 */
final class TamanoDeRespaldo
{
    /** Un respaldo que pesa menos de esta parte del anterior pide atencion. */
    public const FRACCION_MINIMA = 0.5;

    public static function legible(int $bytes): string
    {
        return match (true) {
            $bytes >= 1_048_576 => sprintf('%.1f MB', $bytes / 1_048_576),
            $bytes >= 1024 => sprintf('%.1f KB', $bytes / 1024),
            default => "{$bytes} bytes",
        };
    }

    /**
     * El aviso si $bytes pesa menos de la mitad del respaldo $anterior (null si no hay anterior o no es para tanto).
     *
     * @param array{nombre: string, bytes: int}|null $anterior
     */
    public static function advertencia(int $bytes, ?array $anterior): ?string
    {
        if ($anterior === null || $bytes >= self::FRACCION_MINIMA * $anterior['bytes']) {
            return null;
        }

        return sprintf(
            'Este respaldo pesa %s y el anterior (%s) pesaba %s: menos de la mitad. Revisá que la base no esté vacía o dañada.',
            self::legible($bytes),
            $anterior['nombre'],
            self::legible($anterior['bytes'])
        );
    }
}
