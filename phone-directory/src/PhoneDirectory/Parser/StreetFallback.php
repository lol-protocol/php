<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Utf8;

/**
 * Recognizes a street that has no street-type word ("9 Wexford Close", "8 Clos Saint-Éloi"): the whole line
 * must be a house number followed only by words. Both parsers use it after their street-word check fails.
 *
 * It used to accept any "digits, space, letters" anywhere in the line, which read the middle of a business
 * name ("Restaurante 3 Hermanos") or an apartment line ("Apt 4 Building 7") as a street, and, matching only
 * unaccented letters, cut "8 Clos Saint-Éloi" down to "8 Clos Saint" or missed "14 Ó Briain Close" entirely.
 *
 * Too weak to split a single-line record on its own: the splitter keeps asking for a street word there.
 */
final class StreetFallback
{
    private const NUMBER_FIRST = "/^\\d{1,5}[a-z]?\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*(?:\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*)*$/iu";

    private const DWELLING = "/^(?:apt|apartment|unit|flat|suite|ste|bldg|building)\\.?\\s*#?\\d{1,5}[a-z]?(?:\\s+[\\p{L}\\d#][\\p{L}\\p{M}\\d'’.\\-#]*)*$/iu";

    private const NUMBER_LAST = "/^\\p{L}[\\p{L}\\p{M}'’.\\-]*(?:\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*)*\\s+\\d{1,5}[a-z]?$/iu";

    // "RR 2", "R.F.D. 3, Box 14", "Rural Route 2", "General Delivery": rural mail, with no street at all.
    private const RURAL = '/^(?:(?:r\.?\s?r\.?|r\.?\s?f\.?\s?d\.?|rural\s+route)\s*#?\d{1,3}(?:,?\s+box\s+\d{1,5}[a-z]?)?|general\s+delivery)$/iu';

    // "R. Augusta 100 - 2.º Esq.": "R." (rua) with a house number, so that "R. SILVA" stays a name and
    // "R. SILVA 21 234 5678" a name with its phone.
    private const RUA = "/^r\\.\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*(?:\\s+\\p{L}[\\p{L}\\p{M}'’.\\-]*)*,?\\s+\\d{1,5}[a-z]?(?:\\s*(?:,|[\\-–]\\s).*)?$/iu";

    /** A whole line that is an address in $language by its own shape, though it has no street word. */
    public static function wholeAddress(string $line, string $language): ?string
    {
        return match ($language) {
            'en' => self::matching(self::RURAL, $line),
            'pt' => self::matching(self::RUA, $line),
            default => null,
        };
    }

    public static function numberFirst(string $line): ?string
    {
        return self::matching(self::NUMBER_FIRST, $line);
    }

    /**
     * "Los Aromos 123", "Travessa do Carmo 5": only words, then the house number. The usual order in Spanish,
     * Portuguese, Italian and German addresses, but also the shape of a name like "Restaurante Siglo 21", so
     * callers only ask once the record's name has been read.
     */
    public static function numberLast(string $line): ?string
    {
        return self::matching(self::NUMBER_LAST, $line);
    }

    /**
     * "Apt 4 Building 7", "Unit 3", "Flat 2B Rose Court": an English address that opens with the dwelling
     * and its number instead of a street. The whole line is kept. Like numberLast(), callers only ask once
     * the record's name has been read, since "Suite 16 Lounge" could also be a business name.
     */
    public static function dwelling(string $line): ?string
    {
        return self::matching(self::DWELLING, $line);
    }

    /** The line, trimmed, when the whole of it has the shape of $pattern; null otherwise. */
    private static function matching(string $pattern, string $line): ?string
    {
        $trimmed = trim($line);

        return Utf8::valid($trimmed) && preg_match($pattern, $trimmed) === 1 ? $trimmed : null;
    }
}
