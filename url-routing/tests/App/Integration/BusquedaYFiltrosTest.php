<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/** La búsqueda por ruta, los listados de cincuenta en cincuenta y solo un país abre un lugar. Extremo a extremo, como PagesTest: ver PruebaDeSitio. */
final class BusquedaYFiltrosTest extends PruebaDeSitio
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
}
