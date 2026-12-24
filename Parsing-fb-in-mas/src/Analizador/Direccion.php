<?php

declare(strict_types=1);

namespace ParsingFbInMas\Analizador;

use ParsingFbInMas\Metadatos;

/**
 * La dirección de la página: cuál es, de qué sitio y qué usuario o publicación dice. Es parte de {@see \ParsingFbInMas\Analizador}.
 *
 * @phpstan-import-type Pagina from Metadatos
 */
trait Direccion
{
    /** Si la dirección es de una publicación: su texto no es la biografía de nadie, así que no se guarda. */
    private function esPublicacion(?string $url): bool
    {
        $ruta = self::rutaDe($url);
        if ($ruta === null) {
            return false;
        }
        if (in_array(self::host($url), static::DOMINIOS_DE_PUBLICACION, true) && trim($ruta, '/') !== '') {
            return true;
        }
        foreach (static::PUBLICACIONES as $patron) {
            if (preg_match('~' . $patron . '~i', $ruta) === 1) {
                return true;
            }
        }
        return false;
    }

    /** El usuario que dice la ruta de la dirección, o null si ese segmento está reservado. */
    protected function usuarioDeRuta(?string $url): ?string
    {
        return $this->rutaReservada($url) ? null : self::primerSegmento($url);
    }

    /** Si la ruta empieza por un segmento reservado ({@see \ParsingFbInMas\Analizador::RESERVADOS}): no es la página de un usuario. */
    private function rutaReservada(?string $url): bool
    {
        $segmento = self::primerSegmento($url);
        return $segmento !== null && in_array(strtolower($segmento), static::RESERVADOS, true);
    }

    /**
     * @param Pagina $d
     */
    public static function urlDe(array $d): ?string
    {
        foreach ([$d['canonica'], $d['meta']['og:url'] ?? null, $d['persona']['url'] ?? null] as $url) {
            if ($url !== null && preg_match('#^https?://#i', $url) === 1) {
                return $url;
            }
        }
        return null;
    }

    public static function host(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return null;
        }
        $host = strtolower($host);
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    /** El usuario de una ruta que lo lleva con arroba (`/@ana`), o null si la ruta no empieza por «@». */
    protected static function usuarioConArroba(?string $url): ?string
    {
        $segmento = self::primerSegmento($url);
        return $segmento !== null && str_starts_with($segmento, '@') && strlen($segmento) > 1 ? substr($segmento, 1) : null;
    }

    /** Lo que captura el primer grupo de `$patron` (con delimitadores) en la dirección, o null si no coincide. */
    protected static function deLaDireccion(?string $url, string $patron): ?string
    {
        return $url !== null && preg_match($patron, $url, $m) === 1 ? rawurldecode($m[1]) : null;
    }

    /** La parte de ruta de una dirección, o null si no hay dirección o no tiene ruta. */
    private static function rutaDe(?string $url): ?string
    {
        $ruta = $url === null ? null : parse_url($url, PHP_URL_PATH);
        return is_string($ruta) ? $ruta : null;
    }

    /** Primer segmento de la ruta de una dirección: `/ana.ejemplo/about` da `ana.ejemplo`. */
    protected static function primerSegmento(?string $url): ?string
    {
        $ruta = self::rutaDe($url);
        if ($ruta === null) {
            return null;
        }
        $segmento = explode('/', trim($ruta, '/'))[0];
        return $segmento === '' ? null : rawurldecode($segmento);
    }
}
