<?php

declare(strict_types=1);

namespace App\Support\Web\Host;

use App\Support\Nucleo\Config;
use App\Support\Nucleo\Textos;

/**
 * The languages of a host and the alternate URLs of a path.
 *
 * Part of App\Support\Web\HostParser (its constants and state): it only holds the methods.
 */
trait Idiomas
{
    /**
     * The languages this deployment serves: subdomain => hreflang code. They come from IDIOMAS_ACTIVOS (a
     * comma-separated list of subdomains, in .env), and only a known one counts. Spanish (IDIOMA_BASE) is always there,
     * first: it is the language of the bare domain. These are the only subdomains read as a language, and the only
     * ones announced in hreflang, so a language must be listed here only once its pages are in that language.
     *
     * @return array<string, string>
     */
    public static function idiomas(): array
    {
        // A page asks three times (locale, <html lang>, hreflang): the list is parsed once per value of the setting.
        /** @var array<string, array<string, string>> $porValor */
        static $porValor = [];
        $valor = strtolower((string)Config::get('IDIOMAS_ACTIVOS', self::IDIOMAS_POR_OMISION));
        if (isset($porValor[$valor])) {
            return $porValor[$valor];
        }

        $activos = [self::IDIOMA_BASE => self::IDIOMAS_CONOCIDOS[self::IDIOMA_BASE]];
        foreach (explode(',', $valor) as $codigo) {
            $codigo = trim($codigo);
            if (isset(self::IDIOMAS_CONOCIDOS[$codigo])) {
                $activos[$codigo] = self::IDIOMAS_CONOCIDOS[$codigo];
            }
        }

        return $porValor[$valor] = $activos;
    }

    /**
     * @param list<string>|null $supportedLocales
     */
    public static function getLocale(string $host, ?array $supportedLocales = null): string
    {
        $supportedLocales ??= array_keys(self::idiomas());
        $parsed = self::parse($host);
        $parts = $parsed['parts'];
        $sub = strtolower($parts[0] ?? '');

        // Only treat as locale if there are multiple parts (not just the domain itself)
        if (count($parts) > 2 && in_array($sub, $supportedLocales, true)) {
            return $sub;
        }

        return self::IDIOMA_BASE;
    }

    /**
     * The same $ruta in every language: hreflang code => absolute URL, plus
     * x-default on the bare domain (which serves the default language). With $soloTraducidos, only the languages
     * whose texts exist (Textos::traducido()): the base one and those with a lang/ table.
     *
     * @return array<string, string>
     */
    public static function alternos(string $ruta, bool $soloTraducidos = false): array
    {
        [$esquema, $host] = explode('://', self::origen(), 2);
        $parts = explode('.', $host);
        if (count($parts) > 2 && isset(self::idiomas()[$parts[0]])) {
            array_shift($parts);
        }
        $base = implode('.', $parts);

        $urls = [];
        foreach (self::idiomas() as $subdominio => $hreflang) {
            if ($soloTraducidos && !Textos::traducido($subdominio)) {
                continue;
            }
            $urls[$hreflang] = "{$esquema}://{$subdominio}.{$base}{$ruta}";
        }
        $urls['x-default'] = "{$esquema}://{$base}{$ruta}";

        return $urls;
    }
}
