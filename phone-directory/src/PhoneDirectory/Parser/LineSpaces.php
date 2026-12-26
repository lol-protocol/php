<?php

namespace PhoneDirectory\Parser;

/**
 * Los espacios de una línea copiada de una página o de un procesador de texto: el espacio duro y los demás
 * separadores de Unicode valen lo mismo que un espacio, y la marca BOM no es texto. Sin esto quedaban pegados a
 * nombres y calles (PHP solo recorta los de ASCII), y los puertos, que recortan otros, daban otra cosa.
 */
final class LineSpaces
{
    /** La línea con esos espacios como espacios normales, sin BOM y sin blancos a los lados. */
    public static function trim(string $line): string
    {
        // Con bytes que no son UTF-8 preg_replace devuelve null: la línea se deja como vino.
        $plain = preg_replace(['/\x{FEFF}/u', '/[\x{0085}\p{Z}]/u'], ['', ' '], $line) ?? $line;

        return trim($plain);
    }
}
