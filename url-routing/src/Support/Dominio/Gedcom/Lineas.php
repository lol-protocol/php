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
        if ($fecha !== null && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $fecha, $m) === 1) {
            $l[] = '2 DATE ' . (int)$m[3] . ' ' . self::MESES[(int)$m[2] - 1] . ' ' . $m[1];
        } elseif ($fecha !== null && preg_match('/^\d{4}$/', $fecha) === 1) {
            // Only the year is known, or may be shown: GEDCOM takes a date without day or month.
            $l[] = '2 DATE ' . $fecha;
        }
        if ($lugar !== null && $lugar !== '') {
            $l[] = '2 PLAC ' . self::valor($lugar);
        }
    }

    /** GEDCOM values are single-line, and a literal "@" must be doubled. */
    private static function valor(string $texto): string
    {
        return str_replace('@', '@@', trim((string)preg_replace('/\s+/', ' ', $texto)));
    }
}
