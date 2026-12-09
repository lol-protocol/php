<?php

declare(strict_types=1);

namespace PersonasEspeciales;

use DateTimeImmutable;

/**
 * Un hecho de la auditoría: quién (un identificador opaco, no un nombre), qué y cuándo.
 * No lleva la razón ni la prueba: eso está en la solicitud. Así el historial no acumula datos personales.
 */
final class Evento
{
    public const ACTOR_MAX = 64;

    public readonly string $exclusionId;
    public readonly string $actor;

    public function __construct(
        string $exclusionId,
        public readonly TipoEvento $tipo,
        string $actor,
        public readonly DateTimeImmutable $ocurridoEn,
    ) {
        // El id de la solicitud tiene el largo de un id de Exclusion; el actor, el suyo.
        $this->exclusionId = Texto::limpio($exclusionId, 'exclusión', Exclusion::ID_MAX);
        $this->actor = Texto::limpio($actor, 'actor', self::ACTOR_MAX);
    }
}
