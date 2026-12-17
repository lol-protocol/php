<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

use SistemaNuevo\Auth\Csrf;

/** Cómo responde la API: JSON, errores, método, CSRF y cuerpo del pedido. */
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

    /** Exige ese método HTTP. Si no es, responde 405 y devuelve false: el endpoint tiene que cortar. */
    public static function exigirMetodo(string $metodo): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === $metodo) {
            return true;
        }
        self::metodoNoPermitido();
        return false;
    }

    /** Exige el token CSRF (header X-CSRF-Token). Si falta o es inválido, responde 403 y devuelve false: hay que cortar. */
    public static function exigirCsrf(): bool
    {
        if (Csrf::validarCabecera()) {
            return true;
        }
        self::error(403, 'csrf_invalido', 'token CSRF inválido');
        return false;
    }

    /**
     * Exige el método y el token CSRF de un endpoint que cambia estado. Si falla alguno ya respondió (405 o 403)
     * y devuelve false: hay que cortar.
     */
    public static function exigirMutacion(string $metodo): bool
    {
        return self::exigirMetodo($metodo) && self::exigirCsrf();
    }

    /**
     * Atiende un endpoint con varios métodos HTTP: ejecuta el manejador del método del pedido. GET se lee sin más;
     * cualquier otro método cambia estado y exige el token CSRF. Un método sin manejador responde 405.
     *
     * @param array<string,callable():void> $manejadores por método ('GET', 'POST'...)
     */
    public static function despachar(array $manejadores): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'] ?? '';
        if (!isset($manejadores[$metodo])) {
            self::metodoNoPermitido();
            return;
        }
        if ($metodo !== 'GET' && !self::exigirCsrf()) {
            return;
        }
        $manejadores[$metodo]();
    }

    /**
     * El cuerpo JSON del pedido como array: siempre un array, también si viene vacío, mal formado o no es un
     * objeto (un número, un string). $crudo es para las pruebas; sin él se lee php://input.
     *
     * @return array<array-key,mixed>
     */
    public static function cuerpoJson(?string $crudo = null): array
    {
        $crudo ??= file_get_contents('php://input') ?: '';
        $cuerpo = json_decode($crudo === '' ? '{}' : $crudo, true);
        return is_array($cuerpo) ? $cuerpo : [];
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
