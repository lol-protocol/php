<?php

declare(strict_types=1);

namespace App\Controllers\Genealogy\Retiro;

use App\Repositories\Genealogy\RetiroRepository;
use App\Support\Web\ErrorPage;
use App\Support\Nucleo\Textos;

/**
 * The answer of too many requests and the errors of the form.
 *
 * Part of App\Controllers\Genealogy\RetiroController (its constants and state): it only holds the methods.
 */
trait Avisos
{
    /** A 429 with the reason in a sentence and when to try again, for a visitor who sent too many pedidos. */
    private function demasiados(string $mensaje, int $segundos): string
    {
        http_response_code(429);
        header('Retry-After: ' . max(1, $segundos));

        return ErrorPage::page(429, Textos::t('error.429_pedidos'), htmlspecialchars($mensaje));
    }

    /**
     * @param array{motivo: string, detalle: string, contacto: string} $valores
     * @return array<string, string> field => message
     */
    private static function errores(array $valores): array
    {
        $errores = [];
        if (!isset(RetiroRepository::MOTIVOS[$valores['motivo']])) {
            $errores['motivo'] = Textos::t('retiro.err.motivo');
        }
        if ($valores['detalle'] === '' || mb_strlen($valores['detalle']) > self::MAX_DETALLE || !mb_check_encoding($valores['detalle'], 'UTF-8')) {
            $errores['detalle'] = Textos::t('retiro.err.detalle', ['max' => self::MAX_DETALLE]);
        }
        if (strlen($valores['contacto']) > self::MAX_CONTACTO || filter_var($valores['contacto'], FILTER_VALIDATE_EMAIL) === false) {
            $errores['contacto'] = Textos::t('retiro.err.contacto');
        }

        return $errores;
    }
}
