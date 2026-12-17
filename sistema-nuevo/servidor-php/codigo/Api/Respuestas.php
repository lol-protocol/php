<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

/** Cómo responde la API: el JSON y los errores con su código. */
final class Respuestas
{
    /**
     * Respuesta JSON de la API: el único lugar donde se decide cómo se serializa (UTF-8 crudo, sin escapar).
     * Un json_encode suelto en un endpoint ya fue una inconsistencia real entre endpoints.
     */
    public static function responder(mixed $datos): void
    {
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Respuesta de error de la API. `error` es el texto en español, para quien lee la respuesta a mano
     * (datos/ejemplos/peticiones-api.http); `codigo` es un identificador estable que la interfaz traduce
     * al idioma elegido (claves err_<codigo> en interfaz/js/i18n/). $extra suma datos propios del error,
     * p. ej. retry_after. Todo error de la API sale por acá: pruebas/php/api-error-test.php lo exige.
     *
     * @param array<string,mixed> $extra
     */
    public static function error(int $status, string $codigo, string $mensaje, array $extra = []): void
    {
        http_response_code($status);
        self::responder(['error' => $mensaje, 'codigo' => $codigo] + $extra);
    }

    public static function metodoNoPermitido(): void
    {
        self::error(405, 'metodo_no_permitido', 'método no permitido');
    }

    public static function noEncontrado(): void
    {
        self::error(404, 'ruta_no_encontrada', 'ruta no encontrada');
    }

    public static function noAutenticado(): void
    {
        self::error(401, 'no_autenticado', 'no autenticado');
    }
}
