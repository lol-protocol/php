<?php

declare(strict_types=1);

namespace SistemaNuevo\Auth;

/** El token CSRF de la sesión: pedirlo y validarlo. */
final class Csrf
{
    public static function obtenerToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validarToken(string $token): bool
    {
        if ($token === '' || !isset($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /** CSRF vía header (X-CSRF-Token): así cubre POST y DELETE por igual, sin depender de si hay body. */
    public static function validarCabecera(): bool
    {
        return self::validarToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }
}
