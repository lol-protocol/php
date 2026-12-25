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

    /**
     * La marca de tiempo de una fecha escrita por una persona (sin zona, cuenta como UTC), o null si no es una fecha.
     * PHP convierte «31 de febrero» en 3 de marzo sin decir nada: aquí eso es un error.
     */
    public static function leer(string $texto): ?int
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $texto) !== 1) {
            return null;
        }
        try {
            $fecha = new \DateTimeImmutable($texto, new \DateTimeZone('UTC'));
        } catch (\Exception) {
            return null;
        }
        $avisos = \DateTimeImmutable::getLastErrors();
        return $avisos !== false && $avisos['warning_count'] + $avisos['error_count'] > 0 ? null : $fecha->getTimestamp();
    }

    /** La marca dada (o la de ahora) como `2026-12-01T03:00:00Z`. */
    public static function iso(?int $marca = null): string
    {
        return gmdate(self::FORMATO_ISO, $marca ?? time());
    }
}
