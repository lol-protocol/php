<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\ImageNormalizer;
use MarcalibrosApp\BookmarkStore;
use MarcalibrosApp\Request;
use MarcalibrosApp\Response;
use MarcalibrosApp\View;

/** El marcalibro propio, para quien tiene su enlace: verlo, descargarlo y borrarlo. */
final class OwnBookmarkPages
{
    public function __construct(
        private readonly BookmarkStore $store,
        private readonly Responder $responder,
        private readonly View $view,
        private readonly int $retentionDays,
    ) {
    }

    public function show(string $id): Response
    {
        $bookmark = $this->store->find($id);
        if ($bookmark === null) {
            return $this->responder->notFound('Este marcalibro no existe o ya se borró.');
        }
        return Response::html($this->view->page('mio', [
            'bookmark' => $bookmark,
            'expires' => $this->retentionDays > 0 ? $bookmark['created'] + $this->retentionDays * 86400 : null,
            'retentionDays' => $this->retentionDays,
        ], 'Tu marcalibro', ['private' => true, 'scripts' => ['mio.js'], 'section' => 'crear']), 200, ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-cache']);
    }

    public function image(Request $request, string $id, string $size): Response
    {
        $path = $this->store->imagePath($id, $size);
        if ($path === null) {
            return $this->responder->notFound();
        }
        $headers = ['Cache-Control' => 'private, max-age=3600', 'X-Robots-Tag' => 'noindex, nofollow'];
        if ($request->param('descargar') === '1') {
            [$w, $h] = ImageNormalizer::SIZES[$size];
            $headers['Content-Disposition'] = "attachment; filename=\"marcalibro-{$w}x{$h}.jpg\"";
        }
        return $this->responder->staticFile($request, $path, 'image/jpeg', $headers);
    }

    public function delete(Request $request, string $id): Response
    {
        if ($request->header('sec-fetch-site') === 'cross-site') {
            return Response::text('Petición de otro sitio rechazada.', 403);
        }
        if (!$this->store->delete($id)) {
            return $this->responder->notFound('Este marcalibro no existe o ya se borró.');
        }
        return Response::redirect('/?aviso=borrado');
    }
}
