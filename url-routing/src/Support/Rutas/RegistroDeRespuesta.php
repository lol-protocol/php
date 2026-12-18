<?php

declare(strict_types=1);

namespace App\Support\Rutas;

use App\Support\Nucleo\ServiceLocator;

/**
 * Cuenta un 404 o un 301 por la forma de su URL (ver RegistroDeUrls: nunca la ruta, la consulta ni quién la pidió).
 * Lo que falle aquí no debe llegar a quien visita.
 */
final class RegistroDeRespuesta
{
    private static bool $avisado = false;

    public static function registrar(Router $router): void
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
                self::avisarDelFallo($motivo);
            }
        } catch (\Throwable $e) {
            // Un contador que falla no vale una página fallida, pero quien lleva el sitio debe saber que se detuvo.
            self::avisarDelFallo($e::class);
        }
    }

    /** Dice en el registro que el contador de URLs no funciona: una vez por proceso de PHP, no una por 404. */
    private static function avisarDelFallo(string $motivo): void
    {
        if (self::$avisado) {
            return;
        }
        self::$avisado = true;
        try {
            ServiceLocator::getInstance()->getLogger()->warning('El registro de URLs (URL_LOG_DIR) no está funcionando', ['motivo' => $motivo]);
        } catch (\Throwable) {
            // El propio registro es lo que falló: ya no queda a quién avisar.
        }
    }
}
