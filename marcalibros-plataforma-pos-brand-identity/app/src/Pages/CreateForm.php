<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\BookmarkRejectedException;
use Marcalibros\CropSettings;
use Marcalibros\ImageNormalizer;
use Marcalibros\Label;
use Marcalibros\LandscapeLibrary;
use Marcalibros\Limits;
use Marcalibros\RejectionReason;
use MarcalibrosApp\Request;
use MarcalibrosApp\Response;
use MarcalibrosApp\View;

/** El formulario para crear un marcalibro propio, y los avisos que muestra cuando algo no se puede. */
final class CreateForm
{
    private const LANDSCAPE_NAMES = ['amanecer' => 'Amanecer', 'bosque' => 'Bosque', 'costa' => 'Costa', 'montana' => 'Montaña'];

    public function __construct(
        private readonly LandscapeLibrary $library,
        private readonly UploadedImage $image,
        private readonly Limits $limits,
        private readonly View $view,
    ) {
    }

    /**
     * @param array<string, string> $values Lo que la persona había escrito, para no perderlo al corregir.
     */
    public function render(array $values = [], ?string $error = null, int $status = 200): Response
    {
        $landscapes = [];
        foreach ($this->library->names() as $name) {
            if (preg_match('/^paisaje-([a-z]+)-1920x1080\.jpg\z/', $name, $m) === 1) {
                $landscapes[$name] = self::LANDSCAPE_NAMES[$m[1]] ?? ucfirst($m[1]);
            }
        }
        $values += ['fuente' => 'subida', 'paisaje' => (string) array_key_first($landscapes), 'zoom' => '1', 'x' => '0.5', 'y' => '0.5', 'nombre' => ''];

        return Response::html($this->view->page('crear', [
            'landscapes' => $landscapes,
            'values' => $values,
            'error' => $error,
            'maxMegabytes' => $this->image->maxMegabytes(),
            'maxBytes' => $this->image->maxBytes(),
            'minCropWidth' => $this->limits->minCropWidth,
            'maxZoom' => CropSettings::MAX_ZOOM,
            'labelLength' => Label::MAX_LENGTH,
            'ratio' => ImageNormalizer::RATIO,
        ], 'Crear mi marcalibro', ['scripts' => ['crear.js'], 'section' => 'crear']), $status);
    }

    /** @return array<string, string> Lo que la persona escribió, para volver a mostrarlo. */
    public function values(Request $request): array
    {
        $values = [];
        foreach (['fuente', 'paisaje', 'zoom', 'x', 'y', 'nombre'] as $name) {
            $value = $request->field($name);
            if ($value !== null) {
                $values[$name] = mb_substr($value, 0, 200);
            }
        }
        return $values;
    }

    public function messageFor(BookmarkRejectedException $e): string
    {
        return match ($e->reason) {
            RejectionReason::EmptyFile => 'Elige una imagen para subir.',
            RejectionReason::TooLarge => $this->tooLargeMessage(),
            RejectionReason::TooSmall => 'La zona recortada mide menos de ' . $this->limits->minCropWidth
                . ' px de ancho y saldría borrosa. Baja el zoom o elige una imagen más grande.',
            RejectionReason::Unreadable => 'La subida no se completó. Elige la imagen otra vez.',
            default => $e->userMessage(),
        };
    }

    public function tooLargeMessage(): string
    {
        return 'La imagen pesa demasiado. El máximo es ' . $this->image->maxMegabytes() . ' MB.';
    }

    public function waitText(int $seconds): string
    {
        return $seconds >= 90 ? ceil($seconds / 60) . ' minutos' : 'un minuto';
    }
}
