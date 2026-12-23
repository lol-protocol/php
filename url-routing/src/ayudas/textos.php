<?php

declare(strict_types=1);

use App\Support\Nucleo\Textos;
use App\Support\Web\UrlHelper;

/* Lo que se escribe en una página: texto escapado y texto traducido. */

function esc(mixed $text): string
{
    return UrlHelper::escapar($text);
}

/**
 * A text in the language of the subdomain (lang/{código}.php; Spanish when it is missing). Plain: esc() it where it is shown.
 *
 * @param array<string, string|int> $datos
 */
function t(string $clave, array $datos = []): string
{
    return Textos::t($clave, $datos);
}

/**
 * t() ya escapado para HTML: lo que casi toda vista quiere (`<?= et('retiro.titulo') ?>`). Para un texto que se
 * usa en otra cosa que HTML (una cabecera, un JSON), t().
 *
 * @param array<string, string|int> $datos
 */
function et(string $clave, array $datos = []): string
{
    return esc(t($clave, $datos));
}
