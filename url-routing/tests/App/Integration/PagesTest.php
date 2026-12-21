<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/**
 * Las páginas del sitio y sus errores: contenido, redirecciones, 404 con su pista, marcas para buscadores y exportación.
 * Extremo a extremo, como PagesTest: ver PruebaDeSitio.
 */
class PagesTest extends PruebaDeSitio
{
    /** @return array<string, array{string, string, int, list<string>}> */
    public static function paginas(): array
    {
        return [
            'persona' => [self::GENEALOGIA, '/6128473105/', 200, ['Juan García Hernández', '14 feb 1925', 'Elena Martínez Soto', 'Cónyuge']],
            'ascendencia' => [self::GENEALOGIA, '/6128473108/1/', 200, ['Abuelos', 'Antonio García Fernández', 'Bisabuelos', 'José García Álvarez']],
            'descendencia' => [self::GENEALOGIA, '/6128473101/2/', 200, ['Nietos', 'Juan García Hernández', 'Bisnietos', 'Lucía García Martínez']],
            'vinculos' => [self::GENEALOGIA, '/6128473106/3/', 200, ['Padrino/madrina', 'Carlos García Martínez']],
            'cronologia' => [self::GENEALOGIA, '/6128473103/4/', 200, ['Migración', 'Llega a Guadalajara desde Oviedo.']],
            'suceso' => [self::GENEALOGIA, '/412000006/', 200, ['Matrimonio', 'contrayente', 'Acta de matrimonio']],
            'registro fuente' => [self::GENEALOGIA, '/81372001/1/', 200, ['Parroquia de San José de Analco', 'foja 112']],
            'coleccion arbol' => [self::GENEALOGIA, '/1048293/1/', 200, ['class="arbol"', 'Carlos García Martínez']],
            'grupo dispersion' => [self::GENEALOGIA, '/582317/2/', 200, ['Guadalajara', '50.0']],
            'organizacion miembros' => [self::GENEALOGIA, '/10232/1/', 200, ['Elena Martínez Soto', 'feligrés']],
            'lugar' => [self::GENEALOGIA, '/mx/jal/', 200, ['Jalisco', 'Tlaquepaque']],
            'lugar personas' => [self::GENEALOGIA, '/mx/jal/tlq/1/', 200, ['Rosa García Hernández']],
            'listado personas' => [self::GENEALOGIA, '/b/10/mart%c3%adnez/', 200, ['Carlos García Martínez', 'Lucía García Martínez']],
            'producto' => [self::POS, '/81372047/', 200, ['Camiseta básica', '$199.00 MXN', 'Algodón orgánico', 'Agotado']],
            'producto descontinuado' => [self::POS, '/81372050/', 200, ['descontinuado']],
            'variantes' => [self::POS, '/81372048/1/', 200, ['$749.00 MXN', '$699.00 MXN']],
            'atributos' => [self::POS, '/81372047/2/', 200, ['Color', 'Talla', 'Azul marino']],
            'atributo productos' => [self::POS, '/48215/1/', 200, ['Sudadera con capucha']],
            'coleccion' => [self::POS, '/7300001/', 200, ['Primavera 2026', 'Sudadera con capucha']],
            'grupo' => [self::POS, '/1001/', 200, ['Camisetas', 'Sudaderas', 'Camiseta básica']],
            'listado productos' => [self::POS, '/b/8/', 200, ['Gorra de seis paneles']],
        ];
    }

    /** As the owner, who sees everything: what a visitor sees of living people is tested below. */
    #[DataProvider('paginas')]
    public function testPageRendersFromTheDatabase(string $host, string $uri, int $status, array $esperado): void
    {
        [$codigo, $body] = $this->getComoPropietario($host, $uri);

        $this->assertSame($status, $codigo, $body);
        foreach ($esperado as $texto) {
            $this->assertStringContainsString($texto, $body, "Missing «{$texto}» on {$uri}");
        }
    }

    /** @return array<string, array{string, string, int}> */
    public static function errores(): array
    {
        return [
            'persona inexistente' => [self::GENEALOGIA, '/6128473199/', 404],
            'accion inexistente' => [self::GENEALOGIA, '/6128473105/9/', 404],
            'lugar inexistente' => [self::GENEALOGIA, '/zz/', 404],
            'listado tipo invalido' => [self::GENEALOGIA, '/b/99/', 400],
            'producto inexistente' => [self::POS, '/99999999/', 404],
        ];
    }

    #[DataProvider('errores')]
    public function testErrorStatus(string $host, string $uri, int $status): void
    {
        [$codigo] = $this->get($host, $uri);

        $this->assertSame($status, $codigo);
    }

    /**
     * The three lists of registros (a suceso's, an organización's and "Mis aportes") share one partial: with rows
     * they link each registro, and without any each page says its own thing.
     */
    public function testTheListsOfRegistrosShareOnePartialAndEachSaysItsOwnEmptyMessage(): void
    {
        // Como propietario: un visitante no ve los registros que documentan a personas vivas o privadas.
        $paginas = [
            'suceso' => ['/412000006/', 'Ningún registro documenta este suceso todavía.'],
            'organizacion' => ['/10232/2/', 'No custodia registros cargados.'],
            'aportes' => ['/0/2/', 'No has aportado registros.'],
        ];
        $sinRegistros = self::$dir . '/sin-registros.sqlite';
        copy(self::$dir . '/genealogy.sqlite', $sinRegistros);
        $pdo = new \PDO('sqlite:' . $sinRegistros);
        $pdo->exec('DELETE FROM registro_sucesos; DELETE FROM registros;');

        foreach ($paginas as $nombre => [$uri, $vacio]) {
            $pedir = fn(array $entorno) => $this->get(
                self::GENEALOGIA,
                $uri,
                tokenConfigurado: self::TOKEN,
                autorizacion: self::basic(self::TOKEN),
                entorno: $entorno
            )[1];

            $con = $pedir([]);
            $this->assertStringContainsString('<ul class="lista">', $con, $nombre);
            $this->assertStringContainsString('<span class="meta">', $con, $nombre);
            $this->assertStringNotContainsString($vacio, $con, "{$nombre}: con registros no dice que no hay");

            $sin = $pedir(['DB_DSN_GENEALOGY' => 'sqlite:' . $sinRegistros]);
            $this->assertStringContainsString('<p class="vacio">' . htmlspecialchars($vacio) . '</p>', $sin, $nombre);
        }
    }

    /** The brand comes from .env, not from the view: the genealogy header and title follow SITE_NAME_GENEALOGY. */
    public function testTheGenealogyHeaderShowsTheConfiguredBrand(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/', entorno: ['SITE_NAME_GENEALOGY' => 'conce.com']);

        $this->assertStringContainsString('<a class="marca" href="/">conce.com</a>', $body);
        $this->assertStringContainsString(' · conce.com</title>', $body);
    }

    /** Nothing configured (or blank) leaves the plain name of the site; the POS keeps its own name either way. */
    public function testTheGenealogyHeaderFallsBackWhenNoBrandIsConfigured(): void
    {
        foreach ([[], ['SITE_NAME_GENEALOGY' => '  ']] as $entorno) {
            [, $body] = $this->get(self::GENEALOGIA, '/', entorno: $entorno);
            $this->assertStringContainsString('<a class="marca" href="/">Genealogía</a>', $body);
        }

        [, $body] = $this->get(self::POS, '/', entorno: ['SITE_NAME_GENEALOGY' => 'conce.com']);
        $this->assertStringContainsString('<a class="marca" href="/">Contrastocolor</a>', $body);
        $this->assertStringNotContainsString('conce.com', $body);
    }

    /** The brand is text a deployer types: it must come out escaped. */
    public function testTheConfiguredBrandIsEscaped(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/', entorno: ['SITE_NAME_GENEALOGY' => '<b>x</b> & "y"']);

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt; &amp; &quot;y&quot;', $body);
        $this->assertStringNotContainsString('<b>x</b>', $body);
    }

    /** @return array<string, array{string, string}> */
    public static function noCanonicas(): array
    {
        return [
            'sin barra final' => [self::GENEALOGIA, '/6128473105'],
            'mayusculas' => [self::GENEALOGIA, '/MX/JAL/'],
            'barras dobles' => [self::GENEALOGIA, '//mx//jal/'],
            'pos sin barra' => [self::POS, '/81372047'],
            'carrito en mayuscula' => [self::POS, '/C/'],
            'carrito, ruta antigua' => [self::POS, '/cart/'],
            'pago, ruta antigua' => [self::POS, '/checkout/'],
            'pago, paso antiguo' => [self::POS, '/checkout/payment/'],
        ];
    }

    /** The Location itself isn't observable here (see Support/request.php); Tests\App\Routing\CanonicaTest checks it. */
    #[DataProvider('noCanonicas')]
    public function testNonCanonicalUrlsRedirectPermanently(string $host, string $uri): void
    {
        $this->assertSame(301, $this->get($host, $uri)[0]);
    }

    public function testAMergedPersonaIdRedirectsToThePersonaThatStayed(): void
    {
        $this->assertSame(301, $this->get(self::GENEALOGIA, '/6128473188/')[0]);
        $this->assertSame(301, $this->get(self::GENEALOGIA, '/6128473188/1/')[0], 'and keeps the action');
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/6128473187/')[0], 'an id that never existed is still a 404');
    }

    public function testAPostIsNeverRedirected(): void
    {
        // A 301 would turn it into a GET: it is answered where it was sent (403: no CSRF token).
        $this->assertSame(403, $this->get(self::POS, '/C/1/', 'POST', 'sku=CAM-AZ-M')[0]);
    }

    public function testOrdersAreOnlyReachableByTheirCode(): void
    {
        $this->assertSame(404, $this->getComoPropietario(self::POS, '/order/8137204719000/')[0], 'the old /order/ path is gone');
        $this->assertSame(404, $this->getComoPropietario(self::POS, '/0008137204719000/')[0], 'the row id, padded, is not a code');
        $this->assertSame(200, $this->getComoPropietario(self::POS, '/4821937065182734/')[0]);
    }

    public function testHiddenPersonaPagesAreKeptOutOfSearchEngines(): void
    {
        $noindex = '<meta name="robots" content="noindex">';

        $this->assertStringContainsString($noindex, $this->get(self::GENEALOGIA, self::CARLOS)[1], 'alive');
        $this->assertStringContainsString($noindex, $this->get(self::GENEALOGIA, self::MANUEL . '1/')[1], 'private');
        $this->assertStringNotContainsString($noindex, $this->get(self::GENEALOGIA, '/6128473101/')[1]);
        $this->assertStringNotContainsString($noindex, $this->getComoPropietario(self::GENEALOGIA, self::CARLOS)[1], 'not hidden from the owner');
    }

    /** The form answers 404 for what a visitor can't see, and the owner sees those pages: her footer must not lead nowhere. */
    public function testTheOwnerIsNotOfferedTheWithdrawalFormButAVisitorIs(): void
    {
        $enlace = 'Pedir el retiro de esta página';

        $this->assertStringContainsString($enlace, $this->get(self::GENEALOGIA, '/6128473101/')[1], 'a visitor');
        $this->assertStringNotContainsString($enlace, $this->getComoPropietario(self::GENEALOGIA, '/6128473101/')[1], 'the owner');
        $this->assertStringNotContainsString($enlace, $this->getComoPropietario(self::GENEALOGIA, '/412000007/')[1], 'an event a visitor cannot see');
    }

    /** @return array<string, array{string, string, int, string}> [host, uri, status, the home link it offers] */
    public static function paginasDeError(): array
    {
        return [
            'genealogía: no existe' => [self::GENEALOGIA, '/999999999/', 404, 'Buscar personas'],
            'POS: no existe' => [self::POS, '/9999999999/', 404, 'Ver el catálogo'],
            'genealogía: la cuenta pide la clave' => [self::GENEALOGIA, '/0/', 401, 'Buscar personas'],
        ];
    }

    /**
     * An error is a page of the site (its header, its search box, a way back) and not a bare title, but it has no
     * address of its own: out of the search engines and with no canonical or hreflang links.
     */
    #[DataProvider('paginasDeError')]
    public function testAnErrorIsAPageOfTheSiteWithNoAddressOfItsOwn(string $host, string $uri, int $estado, string $enlace): void
    {
        [$codigo, $cuerpo] = $this->get($host, $uri, tokenConfigurado: self::TOKEN);

        $this->assertSame($estado, $codigo);
        $this->assertStringContainsString("<h1>{$estado} - ", $cuerpo);
        $this->assertStringContainsString('<header>', $cuerpo, 'the layout of the site');
        $this->assertStringContainsString('Volver al inicio', $cuerpo);
        $this->assertStringContainsString($enlace, $cuerpo);
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $cuerpo);
        $this->assertStringNotContainsString('rel="canonical"', $cuerpo);
        $this->assertStringNotContainsString('hreflang', $cuerpo);
    }

    public function testACheckDigitDoesNotTouchAnOrdersRandomCode(): void
    {
        $this->assertSame(200, $this->getComoPropietario(self::POS, '/4821937065182734/')[0]);
        $this->assertSame(
            200,
            $this->get(self::POS, '/4821937065182734/', tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN), entorno: ['IDS_DIGITO_VERIFICADOR' => 'true'])[0]
        );
    }

    public function testWithACheckDigitAShortIdIsNotOfferedPadded(): void
    {
        [, $con] = $this->get(self::GENEALOGIA, '/47/', entorno: ['IDS_DIGITO_VERIFICADOR' => 'true']);
        [, $sin] = $this->get(self::GENEALOGIA, '/47/');

        $this->assertStringContainsString('Quisiste decir', $sin);
        $this->assertStringNotContainsString('Quisiste decir', $con, 'a padded guess would not be valid either');
    }

    /** @return array<string, array{string, string, string}> host, uri, what the 404 must say */
    public static function pistas(): array
    {
        return [
            'id sin ceros' => [self::GENEALOGIA, '/47/', '<a href="/0000000047/">/0000000047/</a> (persona)'],
            'id demasiado largo' => [self::GENEALOGIA, '/123456789012/', 'Ningún tipo usa 12 dígitos'],
            'accion que no existe' => [self::GENEALOGIA, '/6128473101/9/', 'Sus acciones: 1 ascendencia, 2 descendencia'],
            'tipo sin acciones' => [self::POS, '/7300001/1/', 'solo el id, sin acciones'],
            'idioma en la ruta' => [self::GENEALOGIA, '/eng/', 'el idioma va en el subdominio'],
            'palabra' => [self::POS, '/carrito/', 'no llevan palabras'],
            'lugar demasiado hondo' => [self::GENEALOGIA, '/mx/jal/gdl/x/', 'Un lugar es país'],
        ];
    }

    #[DataProvider('pistas')]
    public function testA404SaysWhyFromTheShapeOfTheUrl(string $host, string $uri, string $pista): void
    {
        [$codigo, $body] = $this->get($host, $uri);

        $this->assertSame(404, $codigo);
        $this->assertStringContainsString($pista, $body);
    }

    public function testA404NeverSuggestsAnOrderCode(): void
    {
        $this->assertStringNotContainsString('(orden)', $this->get(self::POS, '/47/')[1]);
    }

    /** @return list<array> the page's JSON-LD objects */
    private static function jsonLd(string $body): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $body, $m);
        return array_map(static fn(string $j): array => json_decode($j, true, flags: JSON_THROW_ON_ERROR), $m[1]);
    }

    public function testPlacePagesHaveBreadcrumbs(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/mx/jal/gdl/1/');

        $this->assertMatchesRegularExpression('#aria-label="Migas de pan">\s*<a href="/">Inicio</a> › <a href="/mx/">México</a> › <a href="/mx/jal/">Jalisco</a> › <a href="/mx/jal/gdl/">Guadalajara</a> › <span aria-current="page">Personas nacidas aquí</span>#', $body);
        $migas = array_values(array_filter(self::jsonLd($body), static fn(array $o): bool => $o['@type'] === 'BreadcrumbList'))[0];
        $this->assertSame(['Inicio', 'México', 'Jalisco', 'Guadalajara', 'Personas nacidas aquí'], array_column($migas['itemListElement'], 'name'));
        $this->assertSame('http://tudominio.local/mx/jal/', $migas['itemListElement'][2]['item']);
    }

    public function testAVisiblePersonaIsDescribedForSearchEnginesAndAHiddenOneIsNot(): void
    {
        $personas = array_values(array_filter(self::jsonLd($this->get(self::GENEALOGIA, '/6128473101/')[1]), static fn(array $o): bool => $o['@type'] === 'Person'));
        $this->assertSame('José García Álvarez', $personas[0]['name']);
        $this->assertSame('http://tudominio.local/6128473101/', $personas[0]['url']);

        foreach ([self::CARLOS, self::MANUEL] as $oculta) {
            $tipos = array_column(self::jsonLd($this->get(self::GENEALOGIA, $oculta)[1]), '@type');
            $this->assertNotContains('Person', $tipos, $oculta);
        }
    }

    public function testAProductIsDescribedWithItsPriceAndAvailability(): void
    {
        $producto = static fn(string $body): array => array_values(array_filter(self::jsonLd($body), static fn(array $o): bool => $o['@type'] === 'Product'))[0];

        $camiseta = $producto($this->get(self::POS, '/81372047/')[1]);
        $this->assertSame('Camiseta básica', $camiseta['name']);
        $this->assertSame(['@type' => 'Offer', 'price' => '199.00', 'priceCurrency' => 'MXN', 'availability' => 'https://schema.org/InStock'], $camiseta['offers']);
        $this->assertSame('https://schema.org/Discontinued', $producto($this->get(self::POS, '/81372050/')[1])['offers']['availability']);
    }

    public function testOrdersCannotBeListedThroughTheSearch(): void
    {
        $this->assertSame(400, $this->getComoPropietario(self::POS, '/b/16/')[0]);
    }

    public function testSearchTreatsPercentLiterally(): void
    {
        [, $body] = $this->get(self::POS, '/b/8/%25/');

        $this->assertStringContainsString('Sin productos disponibles', $body);
    }

    public function testExportIsValidGedcom(): void
    {
        [$codigo, $gedcom] = $this->getComoPropietario(self::GENEALOGIA, '/1048293/3/');

        $this->assertSame(200, $codigo);
        $this->assertStringStartsWith("0 HEAD\r\n", $gedcom);
        $this->assertStringEndsWith("0 TRLR\r\n", $gedcom);
        $this->assertSame(9, substr_count($gedcom, ' INDI'));
        $this->assertStringContainsString("1 NAME Juan /García Hernández/", $gedcom);
        $this->assertStringContainsString("2 DATE 14 FEB 1925", $gedcom);

        // Every pointer used must be defined in the file.
        preg_match_all('/^\d (?:FAMS|FAMC|HUSB|WIFE|CHIL) (@\w+@)/m', $gedcom, $usados);
        preg_match_all('/^0 (@\w+@) /m', $gedcom, $definidos);
        $this->assertSame([], array_values(array_diff(array_unique($usados[1]), $definidos[1])));
    }

    // --- people who may be alive -------------------------------------------------------------------
    // The demo seed has Carlos (1952) and Lucía (1955), presumed alive until 2062: these tests stick to
    // them so they don't depend on the day they run. Juan, Rosa and Elena cross the 110-year line in
    // 2035-2039 and are covered, with a fixed date, by PrivacidadRepositoriesTest.

    public function testDatabaseErrorsDoNotLeakDetails(): void
    {
        $roto = self::$dir . '/roto.sqlite';
        file_put_contents($roto, 'this is not a database');

        $cmd = [PHP_BINARY, dirname(__DIR__, 2) . '/Support/request.php', self::GENEALOGIA, '/6128473105/'];
        $env = ['DB_DSN_GENEALOGY' => "sqlite:{$roto}", 'LOG_FILE' => self::$dir . '/app.log', 'PATH' => (string)getenv('PATH')];
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        $body = (string)stream_get_contents($pipes[1]);
        $stderr = (string)stream_get_contents($pipes[2]);
        proc_close($proc);

        $this->assertStringEndsWith('STATUS:500', $stderr);
        $this->assertStringContainsString('Error interno del servidor', $body);
        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString($roto, $body);
    }
}
