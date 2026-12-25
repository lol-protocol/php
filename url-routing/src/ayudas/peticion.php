<?php

declare(strict_types=1);

use App\Support\Nucleo\ServiceLocator;
use App\Support\Seguridad\AccessPolicy;

/* Lo que una vista pregunta de la petición: quién es, en qué idioma va y su ficha anti-falsificación. */

/** Whether this request is the owner's: pages use it to show controls only she can use. */
function es_propietario(): bool
{
    return AccessPolicy::esPropietario();
}

function get_locale(): string
{
    return ServiceLocator::getInstance()->getLocale();
}

function get_csrf_token(): string
{
    return ServiceLocator::getInstance()->getSessionManager()->crearTokenCsrf();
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
