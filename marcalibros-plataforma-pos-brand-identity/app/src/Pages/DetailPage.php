<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\Catalog;
use MarcalibrosApp\Response;
use MarcalibrosApp\View;

/** La página de un marcalibro del catálogo: sus descargas, sus colores y el anterior y el siguiente. */
final class DetailPage
{
    public function __construct(
        private readonly Catalog $catalog,
        private readonly CatalogTexts $texts,
        private readonly CatalogFiles $files,
        private readonly Responder $responder,
        private readonly View $view,
    ) {
    }

    public function show(string $id): Response
    {
        if (!$this->catalog->has($id)) {
            return $this->responder->notFound('Ese marcalibro no existe en el catálogo.');
        }
        $entry = $this->catalog->get($id);
        $slug = (string) $entry['categoria_slug'];
        $siblings = array_column($this->catalog->byCategory($slug), 'id');
        $position = (int) array_search($id, $siblings, true);

        $item = $this->texts->presentEntry($entry);
        $hasPng = $this->files->hasPng($id);
        $title = $item['motif'] . ' · ' . $item['category'];
        $description = 'Marcalibro de ' . $item['category'] . ' con el motivo «' . $item['motif'] . '», para descargar en SVG' . ($hasPng ? ' o PNG' : '') . '.';
        $share = $hasPng
            ? View::share($title, $description, "/marcalibro/$id", "/catalogo/$id.png", 1400, 200)
            : View::share($title, $description, "/marcalibro/$id", "/catalogo/$id.jpg", 700, 100);
        return Response::html($this->view->page('detalle', [
            'item' => $item,
            'hasPng' => $hasPng,
            'colors' => array_values(array_unique(array_merge([(string) $entry['fondo']], array_map('strval', $entry['colores'])))),
            'authors' => array_map('strval', $entry['autores_inspiracion'] ?? []),
            'previous' => $position > 0 ? $siblings[$position - 1] : null,
            'next' => $position < count($siblings) - 1 ? $siblings[$position + 1] : null,
            'position' => $position + 1,
            'inCategory' => count($siblings),
            'listPage' => intdiv($position, CatalogListing::PER_PAGE) + 1,
        ], $title, ['section' => 'catalogo', 'description' => $description, 'share' => $share]));
    }
}
