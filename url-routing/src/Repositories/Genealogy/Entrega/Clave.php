<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Entrega;

/**
 * The key a delivery is protected with.
 *
 * Part of App\Repositories\Genealogy\EntregaRepository (its constants and state): it only holds the methods.
 */
trait Clave
{
    /** A new key, «XXXX-XXXX-XXXX», from random_int() (never rand()). */
    private static function claveNueva(): string
    {
        $clave = '';
        for ($i = 0; $i < self::LARGO_CLAVE; $i++) {
            $clave .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
        }

        return implode('-', str_split($clave, 4));
    }

    /** What is compared: uppercase, without the dashes and spaces a person adds when typing or reading it out. */
    private static function normalizar(string $clave): string
    {
        return strtoupper(preg_replace('/[\s-]+/u', '', $clave) ?? '');
    }
}
