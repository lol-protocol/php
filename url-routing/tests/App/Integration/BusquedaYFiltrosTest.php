<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/**
 * Las búsquedas por ruta, los listados paginados, las categorías filtradas y la forma de los identificadores.
 * Extremo a extremo, como PagesTest: ver PruebaDeSitio.
 */
class BusquedaYFiltrosTest extends PruebaDeSitio
{
    public function testTheSearchFormIsRedirectedToItsPath(): void
    {
        $this->assertSame(301, $this->get(self::GENEALOGIA, '/?t=10&q=Garc%C3%ADa')[0]);
        $this->assertSame(400, $this->get(self::GENEALOGIA, '/?t=x')[0]);
    }

    /** @return array<string, array{string, string, int}> */
    public static function busquedas(): array
    {
        return [
            'todo' => [self::GENEALOGIA, '/b/10/', 200],
            'texto' => [self::GENEALOGIA, '/b/10/jos%c3%a9/', 200],
            'pagina' => [self::POS, '/b/8/2/', 200],
            'texto solo de digitos, con su pagina' => [self::POS, '/b/8/2026/1/', 200],
            'pagina 1 explicita' => [self::GENEALOGIA, '/b/10/jose/1/', 301],
            'texto en mayusculas codificadas' => [self::GENEALOGIA, '/b/10/jos%C3%89/', 301],
            'sin tipo' => [self::GENEALOGIA, '/b/', 404],
            'pagina que no es numero' => [self::GENEALOGIA, '/b/10/jose/x/', 404],
            'pagina cero' => [self::GENEALOGIA, '/b/10/jose/0/', 404],
            'demasiados segmentos' => [self::GENEALOGIA, '/b/10/jose/2/x/', 404],
            'texto que no es UTF-8' => [self::GENEALOGIA, '/b/10/%ff/', 404],
        ];
    }

    #[DataProvider('busquedas')]
    public function testSearchPaths(string $host, string $uri, int $status): void
    {
        $this->assertSame($status, $this->get($host, $uri)[0], $uri);
    }

    public function testASearchPathFindsWhatTheFormDid(): void
    {
        [, $body] = $this->get(self::GENEALOGIA, '/b/10/jos%c3%a9/');

        $this->assertStringContainsString('José García Álvarez', $body);
        $this->assertStringContainsString('Resultados para «josé»', $body);
        $this->assertStringContainsString('José García Álvarez', $this->get(self::GENEALOGIA, '/b/10/alvarez/')[1], 'without the accent');
    }

    /**
     * A listing shows 50 rows a page and links to the next one only when there is a next one. The
     * controller asks for one row more than a page to know, without a COUNT(*): with 60 rows the
     * second page holds the last 10, and with exactly 50 there is no second page.
     */
    public function testAListingPagesFiftyRowsAtATimeAndLinksOnlyToAPageThatExists(): void
    {
        $archivo = self::$dir . '/pos-paginado.sqlite';
        @unlink($archivo);
        Migrator::forSite(new Database("sqlite:{$archivo}"), 'pos')->migrate();
        $pdo = new \PDO("sqlite:{$archivo}");
        $insertar = $pdo->prepare('INSERT INTO productos (id, nombre, precio_centavos) VALUES (?, ?, 100)');
        for ($i = 1; $i <= 60; $i++) {
            $insertar->execute([20000000 + $i, sprintf('Paginado %02d', $i)]);
        }
        $entorno = ['DB_DSN_POS' => "sqlite:{$archivo}"];

        [$codigo, $primera] = $this->get(self::POS, '/b/8/paginado/', entorno: $entorno);
        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Paginado 01', $primera);
        $this->assertStringContainsString('Paginado 50', $primera);
        $this->assertStringNotContainsString('Paginado 51', $primera, 'the extra row that tells there is more is not shown');
        $this->assertStringContainsString('Siguiente', $primera);
        $this->assertStringNotContainsString('Anterior', $primera);

        [$codigo, $segunda] = $this->get(self::POS, '/b/8/paginado/2/', entorno: $entorno);
        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('Paginado 51', $segunda);
        $this->assertStringContainsString('Paginado 60', $segunda);
        $this->assertStringNotContainsString('Paginado 50', $segunda);
        $this->assertStringContainsString('Anterior', $segunda);
        $this->assertStringNotContainsString('Siguiente', $segunda, 'the last page links to no other');

        $pdo->exec('DELETE FROM productos WHERE id > 20000050');
        $justa = $this->get(self::POS, '/b/8/paginado/', entorno: $entorno)[1];
        $this->assertStringContainsString('Paginado 50', $justa);
        $this->assertStringNotContainsString('Siguiente', $justa, 'exactly a page of rows: nothing after it');
    }

    /** @return array<string, array{string}> */
    public static function noSonLugares(): array
    {
        return [
            '1 letra: funcion' => ['/x/'],
            '3 letras: idioma' => ['/eng/'],
            '4+ letras: texto' => ['/mexico/'],
            'subdivision de 4 letras' => ['/mx/jali/'],
        ];
    }

    /** A place starts with a 2-letter country (ISO 3166-1); below it, codes of 1-3 letters. */
    #[DataProvider('noSonLugares')]
    public function testOnlyACountryStartsAPlace(string $uri): void
    {
        $this->assertSame(404, $this->get(self::GENEALOGIA, $uri)[0], $uri);
    }

    /** @return array<string, array{string, int, list<string>, list<string>}> uri, status, product ids it lists, ids it does not */
    public static function categoriasFiltradas(): array
    {
        return [
            'sin filtros: Ropa trae sus dos subcategorías' => ['/1001/', 200, ['81372047', '81372048'], ['81372049']],
            'por color azul marino' => ['/1001/48213/', 200, ['81372047', '81372048'], ['81372049']],
            'por color rojo' => ['/1001/48215/', 200, ['81372048'], ['81372047', '81372049']],
            'por color blanco' => ['/1001/48214/', 200, ['81372047'], ['81372048']],
            'por material' => ['/1001/48400/', 200, ['81372047'], ['81372048']],
            'por etiqueta' => ['/1001/520002/', 200, ['81372047', '81372048'], []],
            'por color y etiqueta' => ['/1001/48215/520002/', 200, ['81372048'], ['81372047']],
            'una combinación sin productos' => ['/1001/48214/520003/', 200, [], ['81372047', '81372048']],
        ];
    }

    /**
     * @param list<string> $lista
     * @param list<string> $noLista
     */
    #[DataProvider('categoriasFiltradas')]
    public function testACategoryFilteredByASlashSegment(string $uri, int $estado, array $lista, array $noLista): void
    {
        [$codigo, $cuerpo] = $this->get(self::POS, $uri);

        $this->assertSame($estado, $codigo, $uri);
        foreach ($lista as $id) {
            $this->assertStringContainsString("href=\"/{$id}/\"", $cuerpo, "{$uri} should list {$id}");
        }
        foreach ($noLista as $id) {
            $this->assertStringNotContainsString("href=\"/{$id}/\">", $cuerpo, "{$uri} should not list {$id}");
        }
        if ($lista === [] && $estado === 200) {
            $this->assertStringContainsString('Sin productos disponibles', $cuerpo);
        }
    }

    public function testAFilteredCategoryShowsItsFiltersAndHowToDropThem(): void
    {
        [, $cuerpo] = $this->get(self::POS, '/1001/48215/520002/');

        $this->assertStringContainsString('aria-label="Filtros aplicados"', $cuerpo);
        $this->assertStringContainsString('color: Rojo', $cuerpo);
        $this->assertStringContainsString('href="/1001/520002/" aria-current="true" title="Quitar este filtro">color: Rojo', $cuerpo, 'dropping the color keeps the etiqueta');
        $this->assertStringContainsString('href="/1001/48215/" aria-current="true" title="Quitar este filtro">etiqueta: Nuevo', $cuerpo, 'dropping the etiqueta keeps the color');
        // What is still on offer adds a filter, in the canonical order; what is applied is not offered again.
        $this->assertStringContainsString('href="/1001/48215/520001/" rel="nofollow">etiqueta: Algodón orgánico', $this->get(self::POS, '/1001/48215/')[1]);
        $this->assertStringNotContainsString('rel="nofollow">color: Rojo', $cuerpo);
    }

    public function testACategoryOffersOnlyFiltersThatLeadToProducts(): void
    {
        [, $cuerpo] = $this->get(self::POS, '/1001/');

        $this->assertStringContainsString('href="/1001/48215/" rel="nofollow">color: Rojo', $cuerpo);
        $this->assertStringNotContainsString('520003', $cuerpo, 'Oferta is only on a product outside Ropa');
        $this->assertStringNotContainsString('aria-label="Filtros aplicados"', $cuerpo, 'nothing applied yet');
    }

    /** A filtered page is one of many combinations of the same products: out of the search results. */
    public function testAFilteredCategoryIsNoindexAndAnUnfilteredOneIsNot(): void
    {
        $this->assertStringContainsString('<meta name="robots" content="noindex">', $this->get(self::POS, '/1001/48213/')[1]);
        $this->assertStringNotContainsString('<meta name="robots" content="noindex">', $this->get(self::POS, '/1001/')[1]);
    }

    public function testFiltersInTheWrongOrderRedirectToTheCanonicalOne(): void
    {
        $this->assertSame(301, $this->get(self::POS, '/1001/520002/48215/')[0]);
        $this->assertSame(200, $this->get(self::POS, '/1001/48215/520002/')[0]);
    }

    /** @return array<string, array{string}> */
    public static function filtrosQueNoExisten(): array
    {
        return [
            'un color que no existe' => ['/1001/48999/'],
            'una etiqueta que no existe' => ['/1001/520999/'],
            'una categoría que no existe' => ['/1099/48213/'],
            'dos colores' => ['/1001/48213/48214/'],
            'un producto como filtro' => ['/1001/81372047/'],
            'un ancho que no es ningún tipo' => ['/1001/482/'],
            'una acción: la categoría no tiene' => ['/1001/1/'],
            'un filtro a un color (no los filtran)' => ['/48213/1001/'],
            'un filtro a un producto' => ['/81372047/48213/'],
            'más allá de los filtros' => ['/1001/48213/520002/48214/'],
        ];
    }

    #[DataProvider('filtrosQueNoExisten')]
    public function testAFilterThatCannotBeIsA404(string $uri): void
    {
        $this->assertSame(404, $this->get(self::POS, $uri)[0], $uri);
    }

    /** The filters are ids too: with the check digit on, one that does not add up is turned away without a query. */
    public function testWithACheckDigitAFilterIdIsCheckedToo(): void
    {
        [$codigo, $cuerpo] = $this->get(self::POS, '/1007/48213/', entorno: ['IDS_DIGITO_VERIFICADOR' => 'true']);

        $this->assertSame(404, $codigo);
        $this->assertStringContainsString('dígito', $cuerpo, '1007 adds up, 48213 does not: the filter is what is refused');
    }

    /**
     * With the check digit on, an id that does not add up is a 404 that never reaches the database; one that does
     * add up is looked up as always. 6128473101 happens to be valid (the demo's ids are plain numbers), 6128473105
     * exists and is not: with the setting off both are the pages they are.
     */
    public function testACheckDigitTurnsAwayAMisspelledIdWithoutAQuery(): void
    {
        $activo = ['IDS_DIGITO_VERIFICADOR' => 'true'];

        $this->assertSame(200, $this->get(self::GENEALOGIA, '/6128473101/', entorno: $activo)[0], 'valid and present');
        [$codigo, $cuerpo] = $this->get(self::GENEALOGIA, '/6128473105/', entorno: $activo);
        $this->assertSame(404, $codigo, 'present, but its digit does not add up');
        $this->assertStringContainsString('dígito', $cuerpo);
        $this->assertSame(404, $this->get(self::GENEALOGIA, '/6128473105/1/', entorno: $activo)[0], 'also its actions');

        [$codigo, $cuerpo] = $this->get(self::GENEALOGIA, '/6128473107/', entorno: ['IDS_DIGITO_VERIFICADOR' => 'false']);
        $this->assertSame(200, $codigo, 'off: ids are plain numbers');
        $this->assertStringNotContainsString('dígito de verificación', $cuerpo);
    }
}
