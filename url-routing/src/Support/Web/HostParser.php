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
     * @return array{host_sin_puerto: string, partes: list<string>}
     */
    public static function analizar(string $host): array
    {
        // A host name has no case and may end in the dot of a fully qualified name ("POS.Example.com." is
        // "pos.example.com"), so the site and the language of a request do not depend on how its client wrote it.
        $host = strtolower(trim($host));
        // An IPv6 literal ("[::1]:8080") has colons of its own: the port is what follows its closing bracket.
        $corchete = str_starts_with($host, '[') ? strpos($host, ']') : false;
        $hostSinPuerto = rtrim($corchete !== false ? substr($host, 0, $corchete + 1) : explode(':', $host)[0], '.');
        $partes = explode('.', $hostSinPuerto);

        return [
            'host_sin_puerto' => $hostSinPuerto,
            'partes' => $partes,
        ];
    }

    /**
     * Which site serves $host: 'pos' when it is one of POS_DOMAINS (or a subdomain of one), 'genealogy' otherwise.
     * public/index.php picks the router, the database and the layout with it, and ErrorPage the layout of an error.
     */
    public static function sitio(string $host): string
    {
        $dominios = Config::lista((string)Config::get('POS_DOMAINS', '')) ?: self::DOMINIOS_POS_POR_OMISION;

        return self::dominioQueCoincide($host, $dominios) !== null ? 'pos' : 'genealogy';
    }

    /**
     * @param list<string> $dominios
     */
    public static function dominioQueCoincide(string $host, array $dominios): string|null
    {
        $analizado = self::analizar($host);
        $hostSinPuerto = $analizado['host_sin_puerto'];

        foreach ($dominios as $dominio) {
            $minusculas = strtolower($dominio);
            if ($hostSinPuerto === $minusculas || str_ends_with($hostSinPuerto, '.' . $minusculas)) {
                return $dominio;
            }
        }

        return null;
    }
}
