<?php

declare(strict_types=1);

namespace App\Support\Dominio\Gedcom;

/**
 * The lines of an event and the escaping of a value.
 *
 * Part of App\Support\Dominio\GedcomExporter (its constants and state): it only holds the methods.
 */
trait Lineas
{
    /** @param list<string> $l */
    private static function evento(array &$l, string $tag, ?string $fecha, ?string $lugar): void
    {
        if (($fecha === null || $fecha === '') && ($lugar === null || $lugar === '')) {
            return;
        }
        $l[] = "1 {$tag}";
        $fechaGedcom = self::fecha((string)$fecha);
        if ($fechaGedcom !== null) {
            $l[] = "2 DATE {$fechaGedcom}";
        }
        if ($lugar !== null && $lugar !== '') {
            $l[] = '2 PLAC ' . self::valor($lugar);
        }
    }

    /**
     * A date as GEDCOM writes it («12 MAY 1868»), or null when it is not one. A partial date leaves out what is not known,
     * which here is written 00 (see Format::fecha()): «1925-02-00» is «FEB 1925», and «1925-00-00» or «1925», «1925».
     */
    private static function fecha(string $fecha): ?string
    {
        if (preg_match('/^(\d{4})(?!\d)(?:-(\d{2})-(\d{2}))?/', $fecha, $m) !== 1) {
            return null;
        }
        [$anio, $mes, $dia] = [$m[1], (int)($m[2] ?? 0), (int)($m[3] ?? 0)];

        return match (true) {
            $mes === 0 && $dia === 0 => $anio,
            $mes >= 1 && $mes <= 12 && $dia === 0 => self::MESES[$mes - 1] . ' ' . $anio,
            checkdate($mes, $dia, (int)$anio) => $dia . ' ' . self::MESES[$mes - 1] . ' ' . $anio,
            default => null,
        };
    }

    /** GEDCOM values are single-line, and a literal "@" must be doubled. */
    private static function valor(string $texto): string
    {
        return str_replace('@', '@@', trim((string)preg_replace('/\s+/', ' ', $texto)));
    }
}
