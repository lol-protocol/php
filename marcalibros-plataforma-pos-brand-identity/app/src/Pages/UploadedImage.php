<?php

namespace MarcalibrosApp\Pages;

use Marcalibros\BookmarkRejectedException;
use Marcalibros\Limits;
use Marcalibros\RejectionReason;
use MarcalibrosApp\Request;

/** La imagen que sube la persona: cuánto puede pesar y dónde la dejó PHP. */
final class UploadedImage
{
    /**
     * @param \Closure(string): bool $isUploadedFile Comprueba que el archivo vino de una subida HTTP.
     * @param int $serverLimit Lo que el servidor deja subir; si es menor que el límite de la marca, es el que se anuncia.
     */
    public function __construct(
        private readonly Limits $limits,
        private readonly \Closure $isUploadedFile,
        private readonly int $serverLimit = PHP_INT_MAX,
    ) {
    }

    /** El menor límite positivo entre upload_max_filesize y post_max_size; PHP_INT_MAX si no hay ninguno. */
    public static function serverLimitFromIni(): int
    {
        $limits = array_filter([
            Request::iniBytes((string) ini_get('upload_max_filesize')),
            Request::iniBytes((string) ini_get('post_max_size')),
        ], static fn (int $bytes): bool => $bytes > 0);
        return $limits === [] ? PHP_INT_MAX : min($limits);
    }

    /** Tamaño máximo que se puede subir de verdad: el de la marca o el del servidor, el que sea menor. */
    public function maxBytes(): int
    {
        return min($this->limits->maxBytes, $this->serverLimit);
    }

    public function maxMegabytes(): int
    {
        return max(1, intdiv($this->maxBytes(), 1_048_576));
    }

    /** Ruta del archivo subido, o una excepción que explica qué pasó. */
    public function path(Request $request): string
    {
        $file = $request->upload('imagen');
        $error = $file === null ? UPLOAD_ERR_NO_FILE : $file['error'];

        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new BookmarkRejectedException(RejectionReason::EmptyFile);
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new BookmarkRejectedException(RejectionReason::TooLarge);
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new BookmarkRejectedException(RejectionReason::Unreadable);
        }
        // Solo se procesa lo que PHP recibió como subida: nunca una ruta que mande la persona.
        if (!($this->isUploadedFile)($file['tmp_name'])) {
            throw new BookmarkRejectedException(RejectionReason::Unreadable);
        }
        return $file['tmp_name'];
    }
}
