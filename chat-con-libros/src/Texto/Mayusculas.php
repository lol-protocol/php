<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/** Lo que tres clases hacían cada una por su lado: poner en mayúscula la primera letra de un texto. */
final class Mayusculas
{
    /** «elena varela» → «Elena varela»: solo la primera letra (con sus acentos), el resto queda como está. */
    public static function inicial(string $texto): string
    {
        return mb_strtoupper(mb_substr($texto, 0, 1)) . mb_substr($texto, 1);
    }
}
