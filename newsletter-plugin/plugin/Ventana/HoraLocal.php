<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Ventana;

use DateTimeImmutable;
use DateTimeZone;

/** La hora del día en una zona: lo que comparten las ventanas de Conce y de POS. */
final class HoraLocal
{
    /** ¿Son ya las `$hora` en punto o más, ese mismo día, en la zona? */
    public static function llego(DateTimeImmutable $momento, DateTimeZone $zona, int $hora): bool
    {
        return (int) $momento->setTimezone($zona)->format('G') >= $hora;
    }
}
