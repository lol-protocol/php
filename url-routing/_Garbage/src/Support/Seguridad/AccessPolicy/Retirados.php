<?php

declare(strict_types=1);

namespace App\Support\Seguridad\AccessPolicy;

/** Tres atajos de AccessPolicy que solo envolvían a Recuerdo y Revisor para las pruebas. */
trait RetiradosDeAccessPolicy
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

    /** Like renovar(), for the reviewer's session. */
    public static function renovarRevisor(): bool
    {
        return Revisor::renovar();
    }
}
