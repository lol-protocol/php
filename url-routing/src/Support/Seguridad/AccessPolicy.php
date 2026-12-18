<?php

declare(strict_types=1);

namespace App\Support\Seguridad;

use App\Support\Nucleo\Config;
use App\Support\Seguridad\AccessPolicy\Credenciales;
use App\Support\Seguridad\AccessPolicy\Negativas;
use App\Support\Seguridad\AccessPolicy\Recuerdo;
use App\Support\Seguridad\AccessPolicy\Revisor;
use App\Support\Web\ErrorPage;

/**
 * Who may see what is private.
 *
 * The app has no user accounts, so there is exactly one privileged identity,
 * the owner, and it is proven with a shared secret: OWNER_TOKEN. The browser
 * sends it as the password of HTTP Basic auth (any user name) and API clients
 * as `Authorization: Bearer <token>`. Credentials are checked on every request
 * that carries them; once they are accepted the owner is also remembered in
 * the session, so browsing on needs no header (see recordar()).
 *
 * A second secret, REVISOR_TOKEN, identifies the reviewer of exclusions (see esRevisor()): another role,
 * not the owner (esPropietario() stays false for them) and it sees what a visitor sees.
 *
 * It fails closed. With no OWNER_TOKEN, or one shorter than MIN_TOKEN_LENGTH,
 * nobody is the owner and everything private stays private, so forgetting to
 * configure it never opens anything. Send the token only over HTTPS.
 *
 * Two ways to refuse, because they answer different questions:
 *  - ocultar(): 404, identical to a page that doesn't exist. For private data
 *    whose very existence must not be confirmed (ids are guessable URLs).
 *  - pedirCredenciales(): 401, which makes a browser ask for the token. For
 *    places that are known to exist, like the account area (/0/), which is
 *    also where the owner logs in.
 */
final class AccessPolicy
{
    /** A shorter secret is rejected as if it were not set: it would be guessable. */
    public const MIN_TOKEN_LENGTH = 20;

    public const REALM = 'Acceso privado';

    /** The owner's session ends after this long without a request... */
    public const INACTIVIDAD_MAXIMA = 3600;

    /** ...and in any case this long after it started. */
    public const DURACION_MAXIMA = 43200;

    /**
     * @deprecated since 2026-11-12: the 404 has the design of the site (ErrorPage::page()), and a constant cannot draw it.
     *             Kept as the bare body, which is still what ErrorPage::body(404, ErrorPage::NOT_FOUND) is.
     */
    public const CUERPO_404 = '<h1>404 - ' . ErrorPage::NOT_FOUND . '</h1>';

    /** Whether $token is a usable OWNER_TOKEN. */
    public static function tokenValido(?string $token): bool
    {
        return Credenciales::tokenValido($token);
    }

    /** The secret carried by an Authorization header (Basic password or Bearer token), or null. */
    public static function credencial(?string $cabecera): ?string
    {
        return Credenciales::credencial($cabecera);
    }

    /** Pure check, so it can be tested without touching the environment. */
    public static function autoriza(?string $token, ?string $cabecera): bool
    {
        return Credenciales::coincide($token, Credenciales::credencial($cabecera));
    }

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

    /**
     * Whether this request is the reviewer's: the owner (who may act as reviewer too), or someone with REVISOR_TOKEN
     * right now or in a session they opened. The reviewer is not the owner: esPropietario() is false for them.
     */
    public static function esRevisor(): bool
    {
        return self::esPropietario() || Revisor::esElRevisor();
    }

    /** Whether a reviewer could ever authenticate here: REVISOR_TOKEN is set, long enough and not the owner's. */
    public static function configuradoRevisor(): bool
    {
        return Revisor::configurado();
    }

    /** Like renovar(), for the reviewer's session. */
    public static function renovarRevisor(): bool
    {
        return Revisor::renovar();
    }

    /** Like recordar(), for a reviewer who just proved who they are (call it when esRevisor() was true by their token). */
    public static function recordarRevisor(): void
    {
        Revisor::recordar();
    }

    /**
     * 401 asking for the credentials of the reviewer's pages (the owner's also open them); the same 404 as ocultar()
     * when neither secret is usable.
     */
    public static function pedirCredencialesRevisor(): string
    {
        return Negativas::pedirCredenciales(self::configurado() || self::configuradoRevisor());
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

    /** Owner-only responses must never be stored by a shared cache (Cache-Control: private, no-store). */
    public static function marcarPrivada(): void
    {
        Negativas::marcarPrivada();
    }

    /** 404, identical to a page that does not exist (see Negativas::ocultar()). */
    public static function ocultar(): string
    {
        return Negativas::ocultar();
    }

    /** 401 asking for the credentials; the same 404 as ocultar() when no usable OWNER_TOKEN exists. */
    public static function pedirCredenciales(): string
    {
        return Negativas::pedirCredenciales(self::configurado());
    }
}
