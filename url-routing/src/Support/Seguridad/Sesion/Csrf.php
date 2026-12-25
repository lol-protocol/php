<?php

declare(strict_types=1);

namespace App\Support\Seguridad\Sesion;

/**
 * The anti-forgery token of the forms.
 *
 * Part of App\Support\Seguridad\SessionManager (its constants and state): it only holds the methods.
 */
trait Csrf
{
    public function crearTokenCsrf(): string
    {
        $this->asegurarIniciada();
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public function tokenCsrf(): string|null
    {
        return $_SESSION['csrf_token'] ?? null;
    }

    public function validarTokenCsrf(string $token): bool
    {
        $sessionToken = $this->tokenCsrf();
        if ($sessionToken === null) {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }
}
