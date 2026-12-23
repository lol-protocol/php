<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\BookmarkRejectedException;
use Marcalibros\Catalog;
use Marcalibros\LandscapeLibrary;
use MarcalibrosApp\Request;
use MarcalibrosApp\Response;

/** Los archivos que se sirven desde el proyecto: los marcalibros del catálogo, los paisajes y la marca. */
final class CatalogFiles
{
    public function __construct(
        private readonly string $projectRoot,
        private readonly Catalog $catalog,
        private readonly LandscapeLibrary $library,
        private readonly Responder $responder,
    ) {
    }

    /** Se generaron los dos PNG (normal y @2x) de este marcalibro. */
    public function hasPng(string $id): bool
    {
        return is_file($this->pngPath($id, false)) && is_file($this->pngPath($id, true));
    }

    public function brand(Request $request): Response
    {
        return $this->responder->staticFile($request, $this->projectRoot . '/svg/icon-marca.svg', 'image/svg+xml');
    }

    public function svg(Request $request, string $id): Response
    {
        if (!$this->catalog->has($id)) {
            return $this->responder->notFound();
        }
        $path = $this->projectRoot . '/' . $this->catalog->get($id)['svg'];
        $headers = ['Content-Security-Policy' => "default-src 'none'; sandbox"];
        if ($request->param('descargar') === '1') {
            $headers['Content-Disposition'] = 'attachment; filename="' . $id . '.svg"';
        }
        return $this->responder->staticFile($request, $path, 'image/svg+xml', $headers);
    }

    private function pngPath(string $id, bool $double): string
    {
        // El id ya se comprobó contra el manifiesto: nunca llega aquí un texto de la persona sin validar.
        return $this->projectRoot . '/catalog/png/' . $id . ($double ? '@2x' : '') . '.png';
    }

    /** PNG generado con generator/exportar_png.py; si no se generó, no existe (404). */
    public function png(Request $request, string $id, bool $double): Response
    {
        if (!$this->catalog->has($id)) {
            return $this->responder->notFound();
        }
        $headers = [];
        if ($request->param('descargar') === '1') {
            $headers['Content-Disposition'] = 'attachment; filename="' . $id . ($double ? '@2x' : '') . '.png"';
        }
        return $this->responder->staticFile($request, $this->pngPath($id, $double), 'image/png', $headers);
    }

    /** Vista previa JPG de 700 x 100 (la que se usa para compartir si no hay PNG). */
    public function preview(Request $request, string $id): Response
    {
        if (!$this->catalog->has($id)) {
            return $this->responder->notFound();
        }
        return $this->responder->staticFile($request, $this->projectRoot . '/' . $this->catalog->get($id)['vista_previa'], 'image/jpeg');
    }

    public function landscape(Request $request, string $name): Response
    {
        try {
            $path = $this->library->path($name);
        } catch (BookmarkRejectedException) {
            return $this->responder->notFound();
        }
        return $this->responder->staticFile($request, $path, 'image/jpeg');
    }
}
