<?php

declare(strict_types=1);

use App\Support\Nucleo\Carpetas;
use App\Support\Nucleo\ResumenDeError;
use App\Support\Nucleo\ServiceLocator;
use App\Support\Nucleo\Textos;
use App\Support\Nucleo\Vista;
use App\Support\Web\ErrorPage;

/**
 * Dibuja la vista `$name` (resources/views/{name}.php) con `$data`. Una vista que no existe o que falla es un 500, no un
 * 200 con una línea de texto: un buscador la indexaría y el monitoreo no vería nada raro.
 *
 * @param array<string, mixed> $data
 */
function view(string $name, array $data = []): string
{
    // Prevent path traversal attacks
    $file = Carpetas::vistas() . '/' . preg_replace('/\.\./', '', $name) . '.php';

    if (!file_exists($file)) {
        ServiceLocator::getInstance()->getLogger()->warning('View not found', ['view' => $name]);

        return vista_con_error500();
    }

    try {
        return Vista::dibujar($file, $data);
    } catch (\Throwable $e) {
        ServiceLocator::getInstance()->getLogger()->error('View error', ['view' => $name, 'error' => ResumenDeError::de($e)]);

        return vista_con_error500();
    }
}

/** La página 500 con su código de estado: lo que devuelve view() cuando no puede dibujar. */
function vista_con_error500(): string
{
    http_response_code(500);

    return ErrorPage::page(500, Textos::t('error.500'));
}
