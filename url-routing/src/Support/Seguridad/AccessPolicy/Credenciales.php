<?php

declare(strict_types=1);

namespace App\Support\Seguridad\AccessPolicy;

use App\Support\Seguridad\AccessPolicy;

/** Lo que prueba quién es el propietario en una petición: el secreto y las cabeceras que lo llevan. */
final class Credenciales
{
    /** Whether $token is a usable OWNER_TOKEN. */
    public static function tokenValido(?string $token): bool
    {
        return $token !== null && strlen($token) >= AccessPolicy::MIN_TOKEN_LENGTH;
    }

    /**
     * The secret carried by an Authorization header: the password of a Basic
     * credential (the user name is ignored) or a Bearer token. Null when the
     * header is missing or is neither.
     */
    public static function credencial(?string $cabecera): ?string
    {
        if ($cabecera === null) {
            return null;
        }

        if (preg_match('/^Basic\s+([A-Za-z0-9+\/=]+)\s*$/i', $cabecera, $m) === 1) {
            $decodificado = base64_decode($m[1], true);
            if ($decodificado === false || !str_contains($decodificado, ':')) {
                return null;
            }
            // Only the first colon separates the user name; the password may contain more.
            return substr($decodificado, strpos($decodificado, ':') + 1);
        }

        if (preg_match('/^Bearer\s+(\S+)\s*$/i', $cabecera, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    public static function coincide(?string $token, ?string $credencial): bool
    {
        // hash_equals compares in constant time, so the check leaks nothing about the token.
        return $token !== null && self::tokenValido($token) && $credencial !== null && hash_equals($token, $credencial);
    }

    /** Whether this very request carries the owner's credentials. */
    public static function delPedido(?string $token): bool
    {
        $cabecera = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        if (is_string($cabecera)) {
            return self::coincide($token, self::credencial($cabecera));
        }

        // Some SAPIs hand over the parsed Basic password instead of the raw header.
        $clave = $_SERVER['PHP_AUTH_PW'] ?? null;

        return self::coincide($token, is_string($clave) ? $clave : null);
    }

    /** Whether the request carries a credential at all (right or wrong), as opposed to the first ask a browser makes without one. */
    public static function enviada(): bool
    {
        return is_string($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null)
            || is_string($_SERVER['PHP_AUTH_PW'] ?? null);
    }
}
