<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Solicitud;

use App\Repositories\Genealogy\SolicitudRepository;
use App\Support\Web\ErrorPage;

/**
 * The answer of too many requests and the errors of the form.
 *
 * Part of App\Controllers\Genealogy\SolicitudController (its constants and state): it only holds the methods.
 */
trait Avisos
{
    /** A 429 with the reason in a sentence and when to try again, for a visitor who sent too many solicitudes. */
    private function demasiados(string $mensaje, int $segundos): string
    {
        http_response_code(429);
        header('Retry-After: ' . max(1, $segundos));

        return ErrorPage::page(429, 'Demasiadas solicitudes', htmlspecialchars($mensaje));
    }

    /**
     * @param array{derecho: string, detalle: string, contacto: string} $valores
     * @return array<string, string> field => message
     */
    private static function errores(array $valores): array
    {
        $errores = [];
        if (!isset(SolicitudRepository::DERECHOS[$valores['derecho']])) {
            $errores['derecho'] = 'Elige qué quieres pedir.';
        }
        if ($valores['detalle'] === '' || mb_strlen($valores['detalle']) > self::MAX_DETALLE || !mb_check_encoding($valores['detalle'], 'UTF-8')) {
            $errores['detalle'] = 'Cuéntanos qué datos y de qué persona, en hasta ' . self::MAX_DETALLE . ' caracteres.';
        }
        if (strlen($valores['contacto']) > self::MAX_CONTACTO || filter_var($valores['contacto'], FILTER_VALIDATE_EMAIL) === false) {
            $errores['contacto'] = 'Escribe un correo donde podamos responderte.';
        }

        return $errores;
    }
}
