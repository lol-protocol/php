<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\TestCase;
use Tests\Support\ServidorDePrueba;

/**
 * Lo común de las pruebas de Enlaces: las constantes y los ayudantes que comparten.
 */
abstract class PruebaDeEnlaces extends TestCase
{
    use ServidorDePrueba;

    protected const GENEALOGIA = 'tudominio.local';
    protected const POS = 'contrastocolor.local';
    protected const TOKEN = 'token-de-prueba-0123456789';
    /** A crawl that does not end is a bug too (a link that makes a new one every time). */
    protected const MAX_PAGINAS = 600;

    /**
     * One GET, without following redirects.
     *
     * @return array{int, string} status, body
     */
    protected function pedir(string $host, string $ruta, bool $propietario): array
    {
        // A crawl makes hundreds of requests and the limiter allows 100 a minute per IP: start each one fresh.
        self::reiniciarLimitador();
        $respuesta = $this->pedirAlServidor($host, $ruta, $propietario ? ['Authorization' => 'Basic ' . base64_encode('propietario:' . self::TOKEN)] : []);

        return [$respuesta['status'], $respuesta['body']];
    }

    /**
     * The local links of a page: href="/..." of an <a>, without the fragment. Absolute URLs, mailto: and the like
     * are not this site's to check.
     *
     * @return list<string>
     */
    protected static function enlacesDe(string $html): array
    {
        preg_match_all('/<a\s[^>]*href="(\/[^"#]*)"/i', $html, $m);

        return array_values(array_unique(array_map(static fn(string $h): string => html_entity_decode($h, ENT_QUOTES), $m[1])));
    }

    /**
     * Where a crawler starts: the home page, the listings (the search form is not a link) and every URL the sitemap
     * gives, which is how a search engine finds the pages. So the sitemap's own URLs are checked too: each must exist
     * and be the canonical one.
     *
     * @param list<string> $extra
     * @return list<string>
     */
    protected function semillas(string $host, array $extra, bool $propietario): array
    {
        $rutas = [];
        [, $indice] = $this->pedir($host, '/sitemap.xml', $propietario);
        preg_match_all('#<loc>([^<]+)</loc>#', $indice, $partes);
        foreach ($partes[1] as $parte) {
            $rutas[] = (string)parse_url($parte, PHP_URL_PATH);
            [, $xml] = $this->pedir($host, (string)parse_url($parte, PHP_URL_PATH), $propietario);
            preg_match_all('#<loc>([^<]+)</loc>#', $xml, $paginas);
            foreach ($paginas[1] as $pagina) {
                $rutas[] = (string)parse_url($pagina, PHP_URL_PATH);
            }
        }
        $this->assertNotSame([], $rutas, 'the sitemap gave nothing');

        return array_values(array_unique(array_merge(['/'], $extra, $rutas)));
    }

    /**
     * Breadth-first from $inicio. Returns the pages that were reached and the links that were not what they should be.
     *
     * @param list<string> $inicio
     * @return array{list<string>, list<string>}
     */
    protected function recorrer(string $host, array $inicio, bool $propietario): array
    {
        $porVisitar = $inicio;
        $vistas = [];
        $mal = [];
        $origen = array_fill_keys($inicio, '(inicio)');

        while ($porVisitar !== [] && count($vistas) < self::MAX_PAGINAS) {
            $ruta = array_shift($porVisitar);
            if (isset($vistas[$ruta])) {
                continue;
            }
            [$estado, $cuerpo] = $this->pedir($host, $ruta, $propietario);
            $vistas[$ruta] = $estado;

            // Every page links «Mi cuenta». For a visitor the account answers 401 (it asks for the token): that is
            // the design, not a broken link. Nothing behind it is followed.
            if (!$propietario && ($ruta === '/0/' || str_starts_with($ruta, '/0/'))) {
                if ($estado !== 401) {
                    $mal[] = "{$ruta} -> {$estado}, y a un visitante la cuenta le pide la clave (401) (enlazada desde {$origen[$ruta]})";
                }
                continue;
            }
            if ($estado !== 200) {
                $mal[] = "{$ruta} -> {$estado} (enlazada desde {$origen[$ruta]})";
                continue;
            }
            if (!str_contains($cuerpo, '<html')) {
                continue; // a file (GEDCOM, XML): nothing to follow
            }
            foreach (self::enlacesDe($cuerpo) as $enlace) {
                if (!isset($vistas[$enlace]) && !isset($origen[$enlace])) {
                    $origen[$enlace] = $ruta;
                    $porVisitar[] = $enlace;
                }
            }
        }
        $this->assertLessThan(self::MAX_PAGINAS, count($vistas), 'the crawl did not end: a link makes a new link every time');

        return [array_keys($vistas), $mal];
    }

    /**
     * The kinds of page a crawl reached: «#10» (an id of 10 digits), «0» (the account), a letter or a country.
     *
     * @param list<string> $paginas
     * @return list<string>
     */
    protected static function tipos(array $paginas): array
    {
        $tipos = [];
        foreach ($paginas as $ruta) {
            $primero = explode('/', trim($ruta, '/'))[0];
            $tipos[ctype_digit($primero) && $primero !== '0' ? '#' . strlen($primero) : $primero] = true;
        }

        // PHP turns the key '0' into the integer 0.
        return array_map('strval', array_keys($tipos));
    }

    public static function setUpBeforeClass(): void
    {
        self::servidorIniciar('enlaces', ['OWNER_TOKEN' => self::TOKEN]);
    }

    public static function tearDownAfterClass(): void
    {
        self::servidorDetener();
    }
}
