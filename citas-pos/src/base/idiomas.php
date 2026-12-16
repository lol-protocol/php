<?php

declare(strict_types=1);

/**
 * Un valor para lang=: el idioma de dos o tres letras y, si hace falta, la escritura (es, zh-Hans). Se ancla con \z y
 * no con $, que en PHP también casa antes de un salto de línea final.
 */
function esLangValido(string $lang): bool
{
    return preg_match('/^[a-z]{2,3}(-[A-Z][a-z]{3})?\z/', $lang) === 1;
}

/** Una escritura ISO 15924: cuatro letras, la primera en mayúscula (Hans, Latn). */
function esEscrituraValida(mixed $escritura): bool
{
    return is_string($escritura) && preg_match('/^[A-Z][a-z]{3}\z/', $escritura) === 1;
}
