<?php

declare(strict_types=1);

namespace App\Support\Web;

use App\Support\Nucleo\Config;

/**
 * La dirección pública de un sitio (https://conce.com), para armar enlaces absolutos: la que da su clave del .env
 * (SITE_URL_GENEALOGY, SITE_URL_POS) y, si no la tiene, la de esta petición, o la que se pase para un script sin petición.
 */
final class SitioUrl
{
    /** @param string|null $sinConfigurar qué devolver si la clave no está y no hay petición (un script de bin/) */
    public static function de(string $clave, ?string $sinConfigurar = null): string
    {
        return rtrim((string)Config::get($clave, ''), '/') ?: ($sinConfigurar ?? HostParser::origen());
    }
}
