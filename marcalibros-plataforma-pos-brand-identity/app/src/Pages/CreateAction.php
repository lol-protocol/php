<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\Bookmark;
use Marcalibros\BookmarkMaker;
use Marcalibros\BookmarkRejectedException;
use Marcalibros\CropSettings;
use Marcalibros\Label;
use Marcalibros\RejectionReason;
use MarcalibrosApp\BookmarkStore;
use MarcalibrosApp\LabelPolicy;
use MarcalibrosApp\RateLimiter;
use MarcalibrosApp\Request;
use MarcalibrosApp\Response;

/** Crear un marcalibro propio: límite de intentos, revisión del texto, recorte y guardado. */
final class CreateAction
{
    private const RATE_WINDOW = 3600;

    /** @param \Closure(): int $clock Hora actual (se cambia en las pruebas). */
    public function __construct(
        private readonly CreateForm $form,
        private readonly UploadedImage $image,
        private readonly BookmarkMaker $maker,
        private readonly BookmarkStore $store,
        private readonly RateLimiter $limiter,
        private readonly LabelPolicy $labels,
        private readonly int $createsPerHour,
        private readonly int $maxStored,
        private readonly \Closure $clock,
    ) {
    }

    public function create(Request $request): Response
    {
        if ($request->header('sec-fetch-site') === 'cross-site') {
            return Response::text('Petición de otro sitio rechazada.', 403);
        }

        $now = ($this->clock)();
        $subject = 'crear:' . $request->clientIp;
        if (!$this->limiter->attempt($subject, $this->createsPerHour, self::RATE_WINDOW, $now)) {
            $wait = $this->limiter->retryAfter($subject, self::RATE_WINDOW, $now);
            return $this->form->render($this->form->values($request), 'Hiciste muchos intentos seguidos. Vuelve a probar en ' . $this->form->waitText($wait) . '.', 429)
                ->withDefaultHeaders(['Retry-After' => (string) $wait]);
        }
        if ($request->bodyTooLarge) {
            return $this->form->render([], $this->form->tooLargeMessage(), 413);
        }
        if ($this->store->count() >= $this->maxStored) {
            return $this->form->render($this->form->values($request), 'Ahora mismo no se pueden guardar más marcalibros. Vuelve a intentarlo más tarde.', 503);
        }

        $values = $this->form->values($request);
        try {
            $crop = CropSettings::fromArray($request->post);
            // Se revisa el texto ya limpio, que es el que se guarda: con el crudo, un carácter invisible
            // en medio de una palabra o de un correo le ganaba al filtro.
            $label = Label::clean($request->field('nombre'));
            if (($problem = $this->labels->problem($label)) !== null) {
                return $this->form->render($values, $problem, 422);
            }
            $bookmark = $this->make($request, $crop, $label);
            try {
                $this->store->save($bookmark, $now);
            } catch (\RuntimeException $e) {
                error_log('marcalibros: ' . $e->getMessage());
                throw new BookmarkRejectedException(RejectionReason::StorageFailed, $e);
            }
        } catch (BookmarkRejectedException $e) {
            $status = $e->reason === RejectionReason::StorageFailed ? 500 : 422;
            return $this->form->render($values, $this->form->messageFor($e), $status);
        }

        return Response::redirect('/mio/' . $bookmark->id);
    }

    /** El marcalibro recortado, desde la imagen subida o desde un paisaje de la marca. */
    private function make(Request $request, CropSettings $crop, ?string $label): Bookmark
    {
        // Si el campo viene pero no es texto (por ejemplo "fuente[]"), no se adivina: se rechaza.
        $source = array_key_exists('fuente', $request->post) ? ($request->field('fuente') ?? '') : 'subida';

        if ($source === 'paisaje') {
            return $this->maker->fromLibraryImage($request->field('paisaje') ?? '', $crop, $label);
        }
        if ($source === 'subida') {
            return $this->maker->fromUpload($this->image->path($request), $crop, $label);
        }
        throw new BookmarkRejectedException(RejectionReason::InvalidCrop);
    }
}
