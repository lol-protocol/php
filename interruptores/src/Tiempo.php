<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores;

/** Las horas que se guardan y se muestran: siempre UTC, en ISO 8601 con «Z». */
final class Tiempo
{
    public const FORMATO_ISO = 'Y-m-d\TH:i:s\Z';

    /** La marca dada como `2026-12-01 03:00` (sin segundos), para las tablas del panel. */
    public static function corto(int $marca): string
    {
        return gmdate('Y-m-d H:i', $marca);
    }

    /** La marca dada (o la de ahora) como `2026-12-01T03:00:00Z`. */
    public static function iso(?int $marca = null): string
    {
        return gmdate(self::FORMATO_ISO, $marca ?? time());
    }
}
