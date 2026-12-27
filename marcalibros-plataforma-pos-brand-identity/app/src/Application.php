<?php

namespace MarcalibrosApp;

use Marcalibros\BookmarkMaker;
use Marcalibros\Catalog;
use Marcalibros\LandscapeLibrary;
use Marcalibros\Limits;
use MarcalibrosApp\Pages\CatalogFiles;
use MarcalibrosApp\Pages\CatalogListing;
use MarcalibrosApp\Pages\CatalogPages;
use MarcalibrosApp\Pages\CatalogTexts;
use MarcalibrosApp\Pages\CreateAction;
use MarcalibrosApp\Pages\CreateForm;
use MarcalibrosApp\Pages\DetailPage;
use MarcalibrosApp\Pages\OwnBookmarkPages;
use MarcalibrosApp\Pages\Responder;
use MarcalibrosApp\Pages\UploadedImage;

/**
 * La aplicación web de marcalibros, sin cuentas: catálogo para elegir, y un
 * formulario para crear uno propio a partir de una imagen. Recibe una Request y
 * devuelve una Response, así se prueba sin servidor.
 *
 * Quien tiene el enlace de un marcalibro propio puede verlo, descargarlo y
 * borrarlo; nadie más puede encontrarlo. Si se configuró un plazo (MARCALIBROS_RETENTION_DAYS), se borran solos al vencer; por defecto no caducan.
 *
 * Aquí se arma y se decide qué atiende cada dirección; cada página está en Pages/.
 */
final class Application
{
    private const SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'none'; img-src 'self' blob:; font-src 'self'; style-src 'self'; script-src 'self'; "
            . "connect-src 'none'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'no-referrer',
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    private readonly Responder $responder;
    private readonly CatalogPages $catalogPages;
    private readonly DetailPage $detail;
    private readonly CatalogFiles $files;
    private readonly CreateForm $form;
    private readonly CreateAction $create;
    private readonly OwnBookmarkPages $own;

    /**
     * @param \Closure(): int         $clock          Hora actual (se cambia en las pruebas).
     * @param \Closure(string): bool  $isUploadedFile Comprueba que el archivo vino de una subida HTTP.
     * @param int                     $serverUploadLimit Lo que el servidor deja subir (upload_max_filesize y post_max_size); si es menor que el límite de la marca, es el que se anuncia.
     */
    public function __construct(
        Config $config,
        Catalog $catalog,
        LandscapeLibrary $library,
        BookmarkMaker $maker,
        BookmarkStore $store,
        RateLimiter $limiter,
        View $view,
        Limits $limits,
        \Closure $clock,
        \Closure $isUploadedFile,
        int $serverUploadLimit = PHP_INT_MAX,
        LabelPolicy $labels = new LabelPolicy(),
        private readonly ?FuncionesApagables $funciones = null,
    ) {
        $texts = new CatalogTexts($catalog, $view);
        $image = new UploadedImage($limits, $isUploadedFile, $serverUploadLimit);
        $this->responder = new Responder($view);
        $this->files = new CatalogFiles($config->projectRoot, $catalog, $library, $this->responder);
        $this->catalogPages = new CatalogPages($catalog, $texts, new CatalogListing($catalog, $texts), $this->responder, $view);
        $this->detail = new DetailPage($catalog, $texts, $this->files, $this->responder, $view);
        $this->form = new CreateForm($library, $image, $limits, $view);
        $this->create = new CreateAction($this->form, $image, $maker, $store, $limiter, $labels, $config->createsPerHour, $config->maxStored, $clock);
        $this->own = new OwnBookmarkPages($store, $this->responder, $view, $config->retentionDays);
    }

    /** La aplicación armada con su configuración. El reloj, la comprobación de subidas y el tope del servidor solo los cambian las pruebas. */
    public static function create(
        Config $config,
        string $appDirectory,
        ?FuncionesApagables $funciones = null,
        ?\Closure $clock = null,
        ?\Closure $isUploadedFile = null,
        ?int $serverUploadLimit = null,
    ): self {
        $limits = new Limits();
        $bookmarks = $config->bookmarksDirectory();
        $library = new LandscapeLibrary($config->projectRoot . '/images');

        return new self(
            $config,
            new Catalog($config->projectRoot . '/catalog/manifest.json', $funciones === null ? null : $funciones->categoryAllowed(...)),
            $library,
            new BookmarkMaker($bookmarks, $library, $limits),
            new BookmarkStore($bookmarks),
            new RateLimiter($config->attemptsDirectory()),
            new View($appDirectory . '/templates', ['retentionDays' => $config->retentionDays, 'publicUrl' => $config->publicUrl]),
            $limits,
            $clock ?? static fn (): int => time(),
            $isUploadedFile ?? static fn (string $path): bool => is_uploaded_file($path),
            $serverUploadLimit ?? UploadedImage::serverLimitFromIni(),
            funciones: $funciones,
        );
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->route($request);
        } catch (\Throwable $e) {
            error_log('marcalibros: ' . $e::class . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            try {
                $response = $this->responder->errorPage(500, 'Algo falló en el servidor', 'No se pudo completar la acción. Inténtalo de nuevo en unos minutos.');
            } catch (\Throwable) {
                // Ni siquiera la página de error se pudo armar (por ejemplo, falta una plantilla).
                $response = Response::text('Algo falló en el servidor. Inténtalo de nuevo en unos minutos.', 500);
            }
        }
        return $response->withDefaultHeaders(self::SECURITY_HEADERS);
    }

    private function route(Request $request): Response
    {
        // Aplicación apagada con los interruptores (opcional, ver FuncionesApagables): no se atiende nada.
        if ($this->funciones !== null && !$this->funciones->appEnabled()) {
            return $this->funciones->whenOff() === 'no_disponible'
                ? $this->responder->errorPage(503, 'No disponible por ahora', 'Los marcalibros no están disponibles por ahora. Vuelve a intentarlo más tarde.')
                : $this->responder->notFound();
        }

        foreach ($this->routes($request) as $pattern => $actions) {
            if (preg_match($pattern, $request->path, $m) === 1) {
                $action = $actions[$request->method === 'HEAD' ? 'GET' : $request->method] ?? null;
                if ($action === null) {
                    return $this->responder->notAllowed(str_replace('GET', 'GET, HEAD', implode(', ', array_keys($actions))));
                }
                // Vale para todo lo que cambia algo, también para lo que se agregue después.
                if ($request->method === 'POST' && $request->isCrossSite()) {
                    return Response::text('Petición de otro sitio rechazada.', 403);
                }
                return $action($m);
            }
        }
        return $this->responder->notFound();
    }

    /**
     * Qué atiende cada dirección, por método. Los patrones terminan en \z y no en $: con $, un salto de línea final pasaría.
     *
     * @return array<string, array<string, \Closure(array<string>): Response>>
     */
    private function routes(Request $request): array
    {
        return [
            '#^/\z#' => ['GET' => fn (): Response => $this->catalogPages->index($request)],
            '#^/crear\z#' => [
                'GET' => fn (): Response => $this->form->render(),
                'POST' => fn (): Response => $this->create->create($request),
            ],
            '#^/imprimir\z#' => ['GET' => fn (): Response => $this->catalogPages->printSheet($request)],
            '#^/marcalibro/([a-z0-9-]+)\z#' => ['GET' => fn (array $m): Response => $this->detail->show($m[1])],
            '#^/catalogo/([a-z0-9-]+)\.svg\z#' => ['GET' => fn (array $m): Response => $this->files->svg($request, $m[1])],
            '#^/catalogo/([a-z0-9-]+)(@2x)?\.png\z#' => ['GET' => fn (array $m): Response => $this->files->png($request, $m[1], isset($m[2]))],
            '#^/catalogo/([a-z0-9-]+)\.jpg\z#' => ['GET' => fn (array $m): Response => $this->files->preview($request, $m[1])],
            '#^/paisajes/([a-z0-9.-]+)\z#' => ['GET' => fn (array $m): Response => $this->files->landscape($request, $m[1])],
            '#^/marca\.svg\z#' => ['GET' => fn (): Response => $this->files->brand($request)],
            '#^/mio/([^/]+)\z#' => ['GET' => fn (array $m): Response => $this->own->show($m[1])],
            '#^/mio/([^/]+)/(1x|2x)\.jpg\z#' => ['GET' => fn (array $m): Response => $this->own->image($request, $m[1], $m[2])],
            '#^/mio/([^/]+)/eliminar\z#' => ['POST' => fn (array $m): Response => $this->own->delete($m[1])],
        ];
    }
}
