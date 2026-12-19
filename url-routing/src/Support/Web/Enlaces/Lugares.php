<?php

declare(strict_types=1);

namespace App\Support\Web\Enlaces;

/**
 * The links of a place and of an action on a place.
 *
 * Part of App\Support\Web\UrlHelper (its constants and state): it only holds the methods.
 */
trait Lugares
{
    /**
     * @param list<string> $codes
     */
    public function enlaceLugar(array $codes): string
    {
        if (empty($codes) || count($codes) > 3) {
            throw new \InvalidArgumentException('Un lugar tiene entre 1 y 3 codigos');
        }

        // El primero tiene que ser el pais (2 letras) y el resto, de 1 a 3
        // letras: es lo que PlaceMatchStrategy exige para reconocer esta URL
        // al reves. ctype_alpha solo no lo garantiza (aceptaria un pais de
        // 3 letras, por ejemplo), y generar un enlace que no se puede
        // resolver es peor que rechazarlo aqui.
        foreach ($codes as $i => $code) {
            $largoValido = $i === 0 ? strlen($code) === 2 : strlen($code) >= 1 && strlen($code) <= 3;
            if (!ctype_alpha($code) || !$largoValido) {
                throw new \InvalidArgumentException("Codigo de lugar invalido: {$code}");
            }
        }

        return '/' . implode('/', array_map('strtolower', $codes)) . '/';
    }

    /**
     * @param list<string> $codes
     */
    public function accionLugar(array $codes, int|string $codigo): string
    {
        return rtrim($this->enlaceLugar($codes), '/') . '/' . $codigo . '/';
    }
}
