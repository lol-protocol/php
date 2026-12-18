<?php

declare(strict_types=1);

use App\Support\Nucleo\ServiceLocator;
use App\Support\Rutas\RegistroDeUrls;
use App\Support\Rutas\Router;

/*
 * Counts the 404 and 301 answers by the shape of their URL (see App\Support\Rutas\RegistroDeUrls).
 * Included by public/index.php: plain functions, no class, so Composer does not load it by itself.
 */

/**
 * Counts a 404 or a 301 by the shape of its URL (see RegistroDeUrls: never the path, the query or who asked).
 * Whatever goes wrong here must not reach the visitor.
 */
function registrar_url(Router $router): void
{
    try {
        $estado = http_response_code() ?: 200;
        if ($estado !== 301 && $estado !== 404) {
            return;
        }

        $destino = null;
        foreach (headers_list() as $cabecera) {
            if (stripos($cabecera, 'Location:') === 0) {
                $destino = trim(substr($cabecera, 9));
            }
        }
        $motivo = RegistroDeUrls::desdeConfig()->registrar($estado, $_SERVER['REQUEST_URI'] ?? '/', $destino, $router->palabras());
        if ($motivo !== null) {
            registrar_url_fallo($motivo);
        }
    } catch (\Throwable $e) {
        // A counter that fails is not worth a failed page, but whoever runs the site should know it stopped.
        registrar_url_fallo($e::class);
    }
}

/** Says in the log that the URL counter is not working: once per PHP process, not once per 404. */
function registrar_url_fallo(string $motivo): void
{
    static $avisado = false;
    if ($avisado) {
        return;
    }
    $avisado = true;
    try {
        ServiceLocator::getInstance()->getLogger()->warning('El registro de URLs (URL_LOG_DIR) no está funcionando', ['motivo' => $motivo]);
    } catch (\Throwable) {
        // The log itself is what failed: nothing left to tell.
    }
}
