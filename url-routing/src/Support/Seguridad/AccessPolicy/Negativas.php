<?php

declare(strict_types=1);

namespace App\Support\Seguridad\AccessPolicy;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Web\ErrorPage;
use App\Support\Nucleo\Logger;
use App\Support\Nucleo\Textos;

/** Las dos formas de negar lo privado y la marca de las respuestas del propietario. */
final class Negativas
{
    /**
     * A response that holds owner-only content must never be stored by a shared
     * cache: the same URL answers differently depending on who asks.
     */
    public static function marcarPrivada(): void
    {
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
            header('Vary: Authorization', false);
        }
    }

    /**
     * 404, indistinguishable from a page that does not exist: the same status, the same body and no header
     * of its own (marcarPrivada() here told anyone which ids are private pages). Checked in CabecerasDePaginasOcultasTest.
     */
    public static function ocultar(): string
    {
        http_response_code(404);

        return ErrorPage::page(404, Textos::t('error.404'));
    }

    /**
     * 401 asking for the credentials. Without a usable OWNER_TOKEN nobody could answer the
     * challenge, so it is the same 404 as ocultar(), and the log says why.
     */
    public static function pedirCredenciales(bool $configurado): string
    {
        if (!$configurado) {
            Logger::getInstance()->warning('Página privada oculta: OWNER_TOKEN no está configurado o es demasiado corto', [
                'minimo' => AccessPolicy::MIN_TOKEN_LENGTH,
            ]);
            return self::ocultar();
        }

        if (Credenciales::enviada()) {
            // A credential that did not match: worth a line, never the credential nor who sent it.
            Logger::getInstance()->warning('Credencial rechazada en una página privada');
        }

        self::marcarPrivada();
        if (!headers_sent()) {
            header('WWW-Authenticate: Basic realm="' . AccessPolicy::REALM . '", charset="UTF-8"');
        }
        http_response_code(401);

        return ErrorPage::page(401, Textos::t('error.401'));
    }
}
