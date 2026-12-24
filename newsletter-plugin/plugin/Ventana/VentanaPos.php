<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Ventana;

use DateTimeImmutable;
use DateTimeZone;

/** La ventana de envío de POS (docs/01, §1 y §7): la misma para todas las personas, una vez al mes. */
final class VentanaPos
{
    public const DIA_DE_ENVIO = 15;
    public const HORA_DE_ENVIO = 9;
    public const ZONA = 'America/Santiago';

    /** El `ventana_id` de `send_log`: el mes en Santiago, como «2027-01» (docs/05, decisión 30). */
    public static function id(DateTimeImmutable $ahora): string
    {
        return self::enSantiago($ahora)->format('Y-m');
    }

    /**
     * ¿Se puede enviar en este momento? El día 15 desde las 09:00 y hasta que termina el día: el resto del día
     * es para los reintentos del cron, y `send_log` impide que alguien lo reciba dos veces.
     */
    public static function puedeEnviar(DateTimeImmutable $ahora): bool
    {
        $local = self::enSantiago($ahora);
        return (int) $local->format('j') === self::DIA_DE_ENVIO
            && HoraLocal::llego($local, $local->getTimezone(), self::HORA_DE_ENVIO);
    }

    private static function enSantiago(DateTimeImmutable $momento): DateTimeImmutable
    {
        return $momento->setTimezone(new DateTimeZone(self::ZONA));
    }
}
