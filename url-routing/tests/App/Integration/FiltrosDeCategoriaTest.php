<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\PruebaDeSitio;

/** Una categoría filtrada por segmentos de la ruta: qué muestra, qué filtros ofrece y su forma canónica. */
final class FiltrosDeCategoriaTest extends PruebaDeSitio
{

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
}
