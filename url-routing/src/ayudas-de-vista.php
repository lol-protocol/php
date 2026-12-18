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
 * Las funciones que usan las vistas y los controladores (view, enlace, esc, t, fecha…). Las carga public/index.php:
 * fuera de una petición (un script de la línea de comandos, una prueba de unidad) no existen, y ErrorPage lo sabe.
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

function enlace(string $tipo, int|string $id): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->enlace($tipo, $id);
}

/**
 * @param array<string, int|string> $filtros type => id
 */
function filtrado(string $tipo, int|string $id, array $filtros): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->filtrado($tipo, $id, $filtros);
}

function accion(string $tipo, int|string $id, int|string $codigo): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->accion($tipo, $id, $codigo);
}

/**
 * @param list<string> $codes
 */
function enlaceLugar(array $codes): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->enlaceLugar($codes);
}

/**
 * @param list<string> $codes
 */
function accionLugar(array $codes, int|string $codigo): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->accionLugar($codes, $codigo);
}

function busqueda(int $digitos, string $texto = '', int $pagina = 1): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->busqueda($digitos, $texto, $pagina);
}

function cuenta(int|string|null $codigo = null): string
{
    return ServiceLocator::getInstance()->getUrlHelper()->cuenta($codigo);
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
