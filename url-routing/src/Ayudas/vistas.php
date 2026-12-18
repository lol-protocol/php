<?php

declare(strict_types=1);

use App\Support\Dominio\Format;
use App\Support\Nucleo\ResumenDeError;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Nucleo\Textos;
use App\Support\Nucleo\Vista;
use App\Support\Seguridad\AccessPolicy;
use App\Support\Web\ErrorPage;
use App\Support\Web\UrlHelper;

/*
 * What the views and the controllers call as plain functions: drawing a view, escaping, texts, the log, the CSRF token and formats.
 * Included by public/index.php: plain functions, no class, so Composer does not load it by itself.
 */

/**
 * @param array<string, mixed> $data
 */
function view(string $name, array $data = []): string
{
    // Prevent path traversal attacks
    $safeName = preg_replace('/\.\./', '', $name);
    $file = \App\Support\Nucleo\Carpetas::vistas() . '/' . $safeName . '.php';

    // A page that cannot be drawn is a 500, not a 200 with a line of text: a crawler would index it and the
    // monitoring would see nothing wrong.
    if (!file_exists($file)) {
        ServiceLocator::getInstance()->getLogger()->warning('View not found', ['view' => $name]);
        http_response_code(500);

        return ErrorPage::page(500, Textos::t('error.500'));
    }

    try {
        return Vista::dibujar($file, $data);
    } catch (\Throwable $e) {
        ServiceLocator::getInstance()->getLogger()->error('View error', [
            'view' => $name,
            'error' => ResumenDeError::de($e),
        ]);
        http_response_code(500);

        return ErrorPage::page(500, Textos::t('error.500'));
    }
}

/** Whether this request is the owner's: pages use it to show controls only she can use. */
function es_propietario(): bool
{
    return AccessPolicy::esPropietario();
}

function esc(mixed $text): string
{
    return UrlHelper::escape($text);
}

/**
 * A text in the language of the subdomain (lang/{código}.php; Spanish when it is missing). Plain: esc() it where it is shown.
 *
 * @param array<string, string|int> $datos
 */
function t(string $clave, array $datos = []): string
{
    return Textos::t($clave, $datos);
}

/**
 * @param array<string, mixed> $context
 */
function log_info(string $message, array $context = []): void
{
    ServiceLocator::getInstance()->getLogger()->info($message, $context);
}

/**
 * @param array<string, mixed> $context
 */
function log_error(string $message, array $context = []): void
{
    ServiceLocator::getInstance()->getLogger()->error($message, $context);
}

function get_locale(): string
{
    return ServiceLocator::getInstance()->getLocale();
}

function get_csrf_token(): string
{
    return ServiceLocator::getInstance()->getSessionManager()->setCsrfToken();
}

function fecha(?string $valor): string
{
    return Format::fecha($valor, get_locale());
}

function vida(?string $nacimiento, ?string $defuncion): string
{
    return Format::vida($nacimiento, $defuncion);
}

function dinero(int|string|null $centavos, string $moneda = 'MXN'): string
{
    return Format::dinero($centavos, $moneda);
}
