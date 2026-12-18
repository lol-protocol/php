<?php

declare(strict_types=1);

namespace SistemaNuevo\Auth;

/**
 * Autenticación simple por sesión (un único usuario admin, sin roles ni registro).
 *
 * Con protección CSRF: token regenerado en cada login y validado en logout + otros POST.
 * La contraseña nunca se compara en texto plano (password_verify contra un hash bcrypt).
 */
final class Sesion
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // 'secure' solo cuando el pedido llega por HTTPS (un VPS detrás de TLS): en desarrollo, por http://localhost, no se puede.
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => $https]);
        session_start();
    }

    public static function marcarAutenticado(string $username): void
    {
        session_regenerate_id(true);
        $_SESSION['username'] = $username;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function estaAutenticado(): bool
    {
        return isset($_SESSION['username']);
    }

    public static function usuarioActual(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    public static function cerrar(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
