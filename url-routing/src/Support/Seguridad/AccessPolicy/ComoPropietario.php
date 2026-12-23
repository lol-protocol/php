<?php

declare(strict_types=1);

namespace App\Support\Seguridad\AccessPolicy;

use App\Support\Nucleo\Config;

/**
 * The owner's side of AccessPolicy: who is the owner, and remembering and renewing their session.
 *
 * Part of App\Support\Seguridad\AccessPolicy (see its docblock for the rules): it only holds the static methods.
 */
trait ComoPropietario
{
    /** What the session stores to remember the owner; derived from the token, so rotating it ends every session. */
    public static function marcaDeSesion(string $token): string
    {
        return Recuerdo::marca($token);
    }

    /**
     * Pure check of a session's contents, for the same reason as autoriza().
     *
     * @param array<string, mixed> $sesion
     */
    public static function sesionValida(array $sesion, ?string $token, int $ahora): bool
    {
        return Recuerdo::valido($sesion, $token, $ahora);
    }

    private static function token(): ?string
    {
        $token = Config::get('OWNER_TOKEN');

        return is_string($token) ? $token : null;
    }

    /** Whether this request is the owner's: right credentials now, or a session they opened. */
    public static function esPropietario(): bool
    {
        return Credenciales::delPedido(self::token()) || Recuerdo::valido($_SESSION ?? [], self::token(), time());
    }

    /** Whether an owner could ever authenticate here, i.e. OWNER_TOKEN is set and long enough. */
    public static function configurado(): bool
    {
        return Credenciales::tokenValido(self::token());
    }

    /**
     * Counts this request as activity of the owner's session, when it holds a valid one: the hour
     * without activity (INACTIVIDAD_MAXIMA) runs from the last request, not from the last private
     * page. Returns whether it did. It never opens a session: that is recordar()'s job. Call it from
     * any page that recognises the owner, public or not; without it, browsing only public pages let
     * the session expire with no warning.
     */
    public static function renovar(): bool
    {
        return Recuerdo::renovar(self::token());
    }

    /**
     * Remembers an owner who just proved who they are, and keeps an existing session alive (see
     * renovar()). Call it when esPropietario() was true.
     */
    public static function recordar(): void
    {
        Recuerdo::recordar(self::token());
    }
}
