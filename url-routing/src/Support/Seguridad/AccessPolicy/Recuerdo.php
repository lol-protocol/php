<?php

declare(strict_types=1);

namespace App\Support\Seguridad\AccessPolicy;

use App\Support\Seguridad\AccessPolicy;
use App\Support\Seguridad\SessionManager;

/** El propietario recordado en la sesión: qué se guarda, cuándo caduca y cómo se abre o se mantiene viva. */
final class Recuerdo
{
    private const CLAVE_SESION = 'propietario';

    /**
     * What the session stores to remember the owner. It is derived from the
     * token, so rotating OWNER_TOKEN ends every session that was opened with
     * the old one.
     */
    public static function marca(string $token): string
    {
        return hash_hmac('sha256', self::CLAVE_SESION, $token);
    }

    /**
     * Pure check of a session's contents.
     *
     * @param array<string, mixed> $sesion
     */
    public static function valido(array $sesion, ?string $token, int $ahora): bool
    {
        if (!Credenciales::tokenValido($token)) {
            return false;
        }

        $recuerdo = $sesion[self::CLAVE_SESION] ?? null;
        if (!is_array($recuerdo) || !is_string($recuerdo['marca'] ?? null)
            || !is_int($recuerdo['inicio'] ?? null) || !is_int($recuerdo['ultima'] ?? null)) {
            return false;
        }

        return hash_equals(self::marca($token), $recuerdo['marca'])
            && $ahora - $recuerdo['ultima'] <= AccessPolicy::INACTIVIDAD_MAXIMA
            && $ahora - $recuerdo['inicio'] <= AccessPolicy::DURACION_MAXIMA;
    }

    /** Counts this request as activity of a valid session; never opens one. Returns whether it did. */
    public static function renovar(?string $token): bool
    {
        if (!Credenciales::tokenValido($token) || session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $ahora = time();
        if (!self::valido($_SESSION, $token, $ahora)) {
            return false;
        }

        $_SESSION[self::CLAVE_SESION]['ultima'] = $ahora;

        return true;
    }

    /**
     * Remembers an owner who just proved who they are, and keeps an existing session alive. A new session
     * gets a fresh id so one planted before logging in cannot be reused.
     */
    public static function recordar(?string $token): void
    {
        if (self::renovar($token)) {
            return;
        }

        if (!Credenciales::tokenValido($token) || !Credenciales::delPedido($token)) {
            return;
        }

        // Someone who arrives with the credentials and no cookie has no session yet: this is where it starts.
        SessionManager::getInstance()->ensureStarted();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        SessionManager::getInstance()->regenerateId();
        $ahora = time();
        $_SESSION[self::CLAVE_SESION] = ['marca' => self::marca($token), 'inicio' => $ahora, 'ultima' => $ahora];
    }
}
