<?php

declare(strict_types=1);

namespace SistemaNuevo\Api;

use SistemaNuevo\Auth\Csrf;

/** Lo que la API exige del pedido que recibe: método HTTP, token CSRF y cuerpo JSON. */
final class Peticion
{
    /** Exige ese método HTTP. Si no es, responde 405 y devuelve false: el endpoint tiene que cortar. */
    public static function exigirMetodo(string $metodo): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === $metodo) {
            return true;
        }
        Respuestas::metodoNoPermitido();
        return false;
    }

    /** Exige que el pedido sea de lectura (GET o HEAD). Si no, responde 405 y devuelve false: hay que cortar. */
    public static function exigirLectura(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD' || self::exigirMetodo('GET');
    }

    /** Exige el token CSRF (header X-CSRF-Token). Si falta o es inválido, responde 403 y devuelve false: hay que cortar. */
    public static function exigirCsrf(): bool
    {
        if (Csrf::validarCabecera()) {
            return true;
        }
        Respuestas::error(403, 'csrf_invalido', 'token CSRF inválido');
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
            Respuestas::metodoNoPermitido();
            return;
        }
        if ($metodo !== 'GET' && !self::exigirCsrf()) {
            return;
        }
        $manejadores[$metodo]();
    }

    /**
     * El cuerpo JSON del pedido como array: siempre un array, también si viene vacío, mal formado o no es un
     * objeto (un número, un string). Sin caracteres NUL en los textos: PostgreSQL no los admite y PDO cortaba el texto ahí
     * sin avisar («a\0b» se guardaba «a»). $crudo es para las pruebas; sin él se lee php://input.
     *
     * @return array<array-key,mixed>
     */
    public static function cuerpoJson(?string $crudo = null): array
    {
        $crudo ??= file_get_contents('php://input') ?: '';
        $cuerpo = json_decode($crudo === '' ? '{}' : $crudo, true);
        if (!is_array($cuerpo)) {
            return [];
        }
        array_walk_recursive($cuerpo, static function (mixed &$valor): void {
            $valor = is_string($valor) ? str_replace("\0", '', $valor) : $valor;
        });

        return $cuerpo;
    }
}
