<?php

declare(strict_types=1);

namespace PortadasSvg\Libro;

/** Comprobación del dígito de control de un ISSN (el número de una revista o una colección: `0378-5955`). */
final class Issn
{
    /** Si el texto es un ISSN con el dígito de control bien. Admite el guion central, espacios y un `ISSN` delante. */
    public static function valido(string $texto): bool
    {
        $limpio = self::limpiar($texto);
        if (preg_match('/^\d{7}[\dX]$/D', $limpio) !== 1) {
            return false;
        }

        return self::control(substr($limpio, 0, 7)) === $limpio[7];
    }

    /** Los ocho caracteres del ISSN, en mayúsculas y sin guion, espacios ni el `ISSN` de delante. */
    public static function limpiar(string $texto): string
    {
        return strtoupper((string) preg_replace('/^\s*ISSN:?\s*|[\s-]/i', '', $texto));
    }

    /** El dígito de control (`0` a `9` o `X`) de los siete primeros dígitos. */
    public static function control(string $siete): string
    {
        $suma = 0;
        for ($i = 0; $i < 7; $i++) {
            $suma += (int) $siete[$i] * (8 - $i);
        }
        $resto = (11 - $suma % 11) % 11;

        return $resto === 10 ? 'X' : (string) $resto;
    }
}
