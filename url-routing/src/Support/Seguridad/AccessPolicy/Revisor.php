<?php

declare(strict_types=1);

namespace App\Support\Seguridad\AccessPolicy;

use App\Support\Nucleo\Config;

/**
 * The reviewer of exclusions: a second secret, REVISOR_TOKEN, with the owner's rules (at least MIN_TOKEN_LENGTH
 * characters, fails closed, a session that expires, rotating the token ends every session).
 *
 * The reviewer is NOT the owner. Nothing here makes esPropietario() true, so a reviewer sees what a visitor sees
 * (Privacidad::delPedido() gives them the public view) and enters nothing that is the owner's alone. The owner can act
 * as reviewer too. The history cannot tell two reviewers apart: with a shared secret, the actor is just "revisor".
 *
 * A REVISOR_TOKEN equal to OWNER_TOKEN is a mistake in the .env, not a second role: it counts as not set, so the secret
 * stays the owner's and never becomes a reviewer's by accident.
 */
final class Revisor
{
    /** The usable REVISOR_TOKEN: long enough and different from OWNER_TOKEN; null otherwise. */
    public static function token(): ?string
    {
        $token = Config::get('REVISOR_TOKEN');
        if (!is_string($token) || !Credenciales::tokenValido($token)) {
            return null;
        }
        $propietario = Config::get('OWNER_TOKEN');
        if (is_string($propietario) && hash_equals($propietario, $token)) {
            return null;
        }

        return $token;
    }

    public static function configurado(): bool
    {
        return self::token() !== null;
    }

    /** Whether this very request carries the reviewer's credentials, or the session they opened. Not the owner's. */
    public static function esElRevisor(): bool
    {
        $token = self::token();

        return $token !== null
            && (Credenciales::delPedido($token) || Recuerdo::valido($_SESSION ?? [], $token, time(), Recuerdo::CLAVE_REVISOR));
    }

    public static function renovar(): bool
    {
        return Recuerdo::renovar(self::token(), Recuerdo::CLAVE_REVISOR);
    }

    public static function recordar(): void
    {
        Recuerdo::recordar(self::token(), Recuerdo::CLAVE_REVISOR);
    }
}
