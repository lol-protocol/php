<?php

declare(strict_types=1);

namespace App\Support\Web;

use App\Support\Nucleo\Config;
use App\Support\Web\Host\Idiomas;
use App\Support\Web\Host\Origen;

class HostParser
{
    use Idiomas;
    use Origen;

    /**
     * Every language subdomain the URL layer knows (ISO 639-2/T, three letters) and its hreflang code
     * (ISO 639-1): the 30 languages the other projects of this repository work in. Knowing a language is not
     * serving it: see idiomas().
     */
    public const IDIOMAS_CONOCIDOS = [
        'ara' => 'ar', 'ben' => 'bn', 'ces' => 'cs', 'dan' => 'da', 'deu' => 'de', 'ell' => 'el',
        'eng' => 'en', 'fas' => 'fa', 'fin' => 'fi', 'fra' => 'fr', 'heb' => 'he', 'hin' => 'hi',
        'ind' => 'id', 'ita' => 'it', 'jpn' => 'ja', 'kor' => 'ko', 'nld' => 'nl', 'pol' => 'pl',
        'por' => 'pt', 'ron' => 'ro', 'rus' => 'ru', 'spa' => 'es', 'swa' => 'sw', 'swe' => 'sv',
        'tha' => 'th', 'tur' => 'tr', 'ukr' => 'uk', 'urd' => 'ur', 'vie' => 'vi', 'zho' => 'zh',
    ];

    /** The language of the bare domain and of every fallback: always served, always first. */
    public const IDIOMA_BASE = 'spa';

    /** The languages served when IDIOMAS_ACTIVOS says nothing. */
    public const IDIOMAS_POR_OMISION = 'spa,eng';

    /** The domains of the POS when POS_DOMAINS names none (development and the tests). */
    private const DOMINIOS_POS_POR_OMISION = ['contrastocolor.local', 'contrastocolor.test', 'contrastocolor.app'];

    /**
     * @return array{host_without_port: string, parts: list<string>}
     */
    public static function parse(string $host): array
    {
        // A host name has no case and may end in the dot of a fully qualified name ("POS.Example.com." is
        // "pos.example.com"), so the site and the language of a request do not depend on how its client wrote it.
        $host = strtolower(trim($host));
        // An IPv6 literal ("[::1]:8080") has colons of its own: the port is what follows its closing bracket.
        $closing = str_starts_with($host, '[') ? strpos($host, ']') : false;
        $hostWithoutPort = rtrim($closing !== false ? substr($host, 0, $closing + 1) : explode(':', $host)[0], '.');
        $parts = explode('.', $hostWithoutPort);

        return [
            'host_without_port' => $hostWithoutPort,
            'parts' => $parts,
        ];
    }

    /**
     * Which site serves $host: 'pos' when it is one of POS_DOMAINS (or a subdomain of one), 'genealogy' otherwise.
     * public/index.php picks the router, the database and the layout with it, and ErrorPage the layout of an error.
     */
    public static function sitio(string $host): string
    {
        $dominios = Config::lista((string)Config::get('POS_DOMAINS', '')) ?: self::DOMINIOS_POS_POR_OMISION;

        return self::matchesDomain($host, $dominios) !== null ? 'pos' : 'genealogy';
    }

    /**
     * @param list<string> $domains
     */
    public static function matchesDomain(string $host, array $domains): string|null
    {
        $parsed = self::parse($host);
        $hostWithoutPort = $parsed['host_without_port'];

        foreach ($domains as $domain) {
            $lower = strtolower($domain);
            if ($hostWithoutPort === $lower || str_ends_with($hostWithoutPort, '.' . $lower)) {
                return $domain;
            }
        }

        return null;
    }
}
