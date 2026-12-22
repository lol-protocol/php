<?php

declare(strict_types=1);

use App\Support\Nucleo\ServiceLocator;
use App\Support\Seguridad\AccessPolicy;
use App\Support\Web\FormularioPublico;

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
    return ServiceLocator::getInstance()->getSessionManager()->setCsrfToken();
}

/** El campo oculto que lleva la ficha de un formulario POST: `<?= campo_csrf() ?>` dentro de cada <form>. */
function campo_csrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . esc(get_csrf_token()) . '">';
}

/** El campo señuelo de un formulario público (ver FormularioPublico): `<?= campo_trampa(t('retiro.trampa')) ?>`; el texto se escapa aquí. */
function campo_trampa(string $etiqueta): string
{
    return '<label>' . esc($etiqueta) . ' <input type="text" name="' . FormularioPublico::CAMPO_TRAMPA . '" tabindex="-1" autocomplete="off"></label>';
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
