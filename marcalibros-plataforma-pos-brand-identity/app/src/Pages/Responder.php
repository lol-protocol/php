<?php

namespace MarcalibrosApp\Pages;

use MarcalibrosApp\Request;
use MarcalibrosApp\Response;
use MarcalibrosApp\View;

/** Las respuestas que comparten todas las páginas: un archivo del disco, y las páginas de error. */
final class Responder
{
    public function __construct(private readonly View $view)
    {
    }

    /** @param array<string, string> $extra */
    public function staticFile(Request $request, string $path, string $contentType, array $extra = []): Response
    {
        $size = @filesize($path);
        $time = @filemtime($path);
        if ($size === false || $time === false || !is_file($path)) {
            return $this->notFound();
        }
        $etag = '"' . dechex($size) . '-' . dechex($time) . '"';
        $headers = $extra + ['Cache-Control' => 'public, max-age=3600'];
        $headers['ETag'] = $etag;
        if (self::matches($request->header('if-none-match'), $etag)) {
            return new Response(304, $headers);
        }
        return Response::file($path, $contentType, $headers);
    }

    /**
     * El navegador ya tiene esta versión. La cabecera puede traer varias, y con "W/" delante: nginx vuelve
     * débil el ETag de lo que comprime (los SVG), y esta comparación no distingue débil de fuerte.
     */
    private static function matches(?string $ifNoneMatch, string $etag): bool
    {
        foreach (explode(',', $ifNoneMatch ?? '') as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '*' || preg_replace('#^W/#', '', $candidate) === $etag) {
                return true;
            }
        }
        return false;
    }

    public function notFound(string $message = 'La página que buscas no existe.'): Response
    {
        return $this->errorPage(404, 'No encontrado', $message);
    }

    public function notAllowed(string $allow): Response
    {
        return $this->errorPage(405, 'Acción no permitida', 'Esta dirección no acepta ese tipo de petición.')
            ->withDefaultHeaders(['Allow' => $allow]);
    }

    public function errorPage(int $status, string $title, string $message): Response
    {
        return Response::html($this->view->page('error', ['status' => $status, 'heading' => $title, 'message' => $message], $title), $status);
    }
}
