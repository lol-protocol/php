<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\Catalog;
use MarcalibrosApp\Request;

/** Qué marcalibros se ven con unos filtros, y en qué página del listado. */
final class CatalogListing
{
    public const PER_PAGE = 25;

    public function __construct(private readonly Catalog $catalog, private readonly CatalogTexts $texts)
    {
    }

    /**
     * La página pedida de los marcalibros que cumplen los filtros; la comparten el catálogo y la hoja
     * para imprimir, así ambos muestran lo mismo en el mismo orden.
     *
     * @return array{total: int, page: int, pages: int, items: list<array<string, mixed>>}
     */
    public function page(Request $request, CatalogFilters $filters): array
    {
        $all = $this->catalog->search($filters->slug, $filters->motif, $filters->hex());
        $pages = max(1, (int) ceil(count($all) / self::PER_PAGE));
        $requested = $request->param('pagina');
        $page = $requested !== null && ctype_digit($requested) ? max(1, min($pages, (int) $requested)) : 1;
        $items = array_map($this->texts->presentEntry(...), array_slice($all, ($page - 1) * self::PER_PAGE, self::PER_PAGE));
        return ['total' => count($all), 'page' => $page, 'pages' => $pages, 'items' => $items];
    }

    /** @return array<string, mixed>|null La categoría de los filtros, si hay una. */
    public function category(CatalogFilters $filters): ?array
    {
        foreach ($this->catalog->categories() as $category) {
            if ($category['slug'] === $filters->slug) {
                return $category;
            }
        }
        return null;
    }
}
