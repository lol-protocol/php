<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\Catalog;
use MarcalibrosApp\Request;
use MarcalibrosApp\Response;
use MarcalibrosApp\View;

/** Las listas del catálogo: la portada, una categoría o un filtro, y la hoja para imprimir. */
final class CatalogPages
{
    private const SAMPLE_PER_CATEGORY = 2;

    /** Imagen para compartir la portada: un paisaje de la marca ya en 1200 x 630. */
    private const SHARE_IMAGE = 'paisaje-bosque-1200x630.jpg';

    public function __construct(
        private readonly Catalog $catalog,
        private readonly CatalogTexts $texts,
        private readonly CatalogListing $listing,
        private readonly Responder $responder,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = CatalogFilters::fromRequest($request, $this->catalog);
        if (is_string($filters)) {
            return $this->responder->notFound($filters);
        }
        return $filters->isEmpty() ? $this->cover($request) : $this->results($request, $filters);
    }

    /** Portada: unas muestras de cada categoría, para recorrerlas todas sin pasar por cada página. */
    private function cover(Request $request): Response
    {
        $groups = [];
        foreach ($this->catalog->categories() as $category) {
            $sample = array_slice($this->catalog->byCategory((string) $category['slug']), 0, self::SAMPLE_PER_CATEGORY);
            $groups[] = ['category' => $category, 'items' => array_map($this->texts->presentEntry(...), $sample)];
        }
        $total = $this->catalog->count();
        $description = 'Marcalibros para descargar: ' . $total . ' diseños de movimientos literarios y tipos de texto, o crea el tuyo con tu imagen.';
        return $this->catalogPage($request, null, [
            'groups' => $groups,
            'current' => null,
            'heading' => null,
            'lead' => null,
            'items' => [],
            'page' => 1,
            'pages' => 1,
            'total' => $total,
        ], 'Marcalibros', ['description' => $description, 'share' => $this->shareCover('Marcalibros', $description, '/')]);
    }

    /** Una categoría, o el resultado de un filtro. */
    private function results(Request $request, CatalogFilters $filters): Response
    {
        $list = $this->listing->page($request, $filters);
        $current = $this->listing->category($filters);
        [$heading, $lead] = $this->texts->listingText($current, $filters, $list['total']);
        $title = $heading . ' · Marcalibros';

        return $this->catalogPage($request, $filters, $list + [
            'groups' => [],
            'current' => $current,
            'heading' => $heading,
            'lead' => $lead,
        ], $title, ['share' => $this->shareCover($title, $lead, $this->view->url('/', $filters->query()))]);
    }

    /**
     * La plantilla del catálogo con lo que comparten la portada y los resultados: las categorías y los filtros.
     *
     * @param array<string, mixed> $data
     * @param array{description?: string, share: array<string, string|int>} $options
     */
    private function catalogPage(Request $request, ?CatalogFilters $filters, array $data, string $title, array $options): Response
    {
        $categories = $this->catalog->categories();
        $families = [];
        foreach ($categories as $category) {
            $families[(string) $category['familia']][] = $category;
        }
        return Response::html($this->view->page('catalogo', $data + [
            'families' => $families,
            'catalogTotal' => $this->catalog->count(),
            'categoryCount' => count($categories),
            'notice' => $request->param('aviso') === 'borrado' ? 'Se eliminó tu marcalibro.' : null,
            'filters' => ['motivo' => $filters?->motif, 'color' => $filters?->color],
            'motifOptions' => $this->texts->motifOptions(),
            'colorOptions' => $this->texts->colorOptions(),
        ], $title, $options + ['scripts' => ['catalogo.js'], 'section' => 'catalogo']));
    }

    /**
     * Hoja para imprimir: los mismos marcalibros que muestra la página del catálogo con esos filtros
     * (mismo orden y misma paginación), uno bajo otro y en tamaño real, con guías de corte.
     */
    public function printSheet(Request $request): Response
    {
        $filters = CatalogFilters::fromRequest($request, $this->catalog);
        if (is_string($filters)) {
            return $this->responder->notFound($filters);
        }
        $list = $this->listing->page($request, $filters);
        $page = $list['page'];
        $current = $this->listing->category($filters);
        $title = $current !== null ? (string) $current['nombre'] : ($filters->filtering() ? 'Resultados' : 'Todos los marcalibros');
        $query = $filters->query();

        return Response::html($this->view->page('imprimir', $list + [
            'heading' => $title,
            'backUrl' => $this->view->url('/', $query + ['pagina' => $page > 1 ? $page : null]),
            'pageUrl' => fn (int $n): string => $this->view->url('/imprimir', $query + ['pagina' => $n > 1 ? $n : null]),
        ], 'Imprimir · ' . $title, ['private' => true, 'scripts' => ['imprimir.js'], 'section' => 'catalogo']));
    }

    /** @return array{title: string, description: string, url: string, image: string, width: int, height: int} */
    private function shareCover(string $title, string $description, string $url): array
    {
        return View::share($title, $description, $url, '/paisajes/' . self::SHARE_IMAGE, 1200, 630);
    }
}
