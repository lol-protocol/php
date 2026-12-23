<?php

declare(strict_types=1);

namespace App\Support\Seguridad\AccessPolicy;

/**
 * The reviewer's side of AccessPolicy: REVISOR_TOKEN, its session and its refusal.
 *
 * Part of App\Support\Seguridad\AccessPolicy (see its docblock for the rules): it only holds the static methods.
 */
trait ComoRevisor
{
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
}
