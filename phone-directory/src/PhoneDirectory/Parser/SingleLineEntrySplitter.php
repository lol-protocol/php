<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Utf8;
use PhoneDirectory\Words;

/**
 * Splits a single "NAME ... STREET ... PHONE" line, the layout most historical directories actually use
 * (one printed line per person), as opposed to this project's original one-field-per-physical-line
 * assumption.
 *
 * Two strategies, tried in order:
 *
 * 1. Field splitting: the line has strong delimiters (commas, dot leaders, tabs, or runs of spaces/dashes),
 *    common in CSV-like exports and OCR output. Splitting on those gives clean fields, and the one that
 *    looks like a street (via $looksLikeStreet) can be anywhere in the line — first or last, since street
 *    number placement varies by convention ("12 Oak Street" vs "Calle Mayor 12"). When the commas are only
 *    around the surname ("GARCÍA LÓPEZ, Juan Calle Mayor 12 91 234 56 78"), the street field still holds the
 *    rest of the name and the phone: it hands the phone over and, where the number comes last, a lone first word.
 * 2. Digit-boundary splitting: no such delimiters (fields run together with single spaces, e.g.
 *    "SMITH John 12 Oak Street 555-123-4567"). Here the first digit in the line, once any phone number is
 *    removed, is assumed to start the street — true for the number-first convention this covers, since
 *    names in this project's supported languages essentially never contain digits.
 *    Where the house number comes last ("GARCÍA Juan Calle Mayor 12"), the first digit is the end of the
 *    street instead: a $streetStart callback, given the text before that digit, says where the street
 *    really begins (its street word), and that part moves from the name to the street.
 *
 * @phpstan-type SplitEntry array{name: string, street: string, phone: string|null}
 */
final class SingleLineEntrySplitter
{
    // Requires at least 2 literal dots for a "dot leader" (so "Mrs. John" and "St. Louis" don't split on
    // their single abbreviation period) and at least 2 literal spaces or dashes for those to count either.
    // A pipe or a semicolon between fields (a spreadsheet exported as text) separates them too.
    private const FIELD_DELIMITER = '/\s*[,|;]\s*|(?:\.\s?){2,}|\t+|[ ]{2,}|[-\x{2013}\x{2014}]{2,}/u';

    /**
     * $surnameWordCount: with no delimiter to go by (the digit-boundary strategy), the name portion is
     * plain text like "SMITH John" or, for a 2-surname language, "GARCIA LOPEZ Juan" — this project's
     * directories are consistently surname-first even without a comma, so that many leading words are
     * read as the surname and the rest as the given name(s). Field splitting doesn't need this: its
     * fields already come out in surname-first order through the comma join in splitByFields().
     *
     * $streetStart: for a language that writes the house number after the street, a function that takes
     * the text before the first digit and returns the byte offset where the street starts in it, or null
     * if it finds none (the line is then split as before).
     *
     * @param (callable(string): ?int)|null $streetStart
     * @return SplitEntry|null
     */
    public static function split(
        string $line,
        callable $looksLikeStreet,
        int $surnameWordCount = 1,
        ?string $language = null,
        ?callable $streetStart = null
    ): ?array
    {
        // Text that is not UTF-8 cannot be split into fields; the unicode patterns below would fail on it.
        // Nor is a line that is all address ("R. do Ouro, 12") a whole record, though its comma makes it look like one.
        if (!Utf8::valid($line) || StreetFallback::wholeAddress($line, $language ?? '') !== null) {
            return null;
        }

        // A phone the scan misread ("555-l23-4567") would otherwise pass for a street starting with a digit.
        $line = PhonePattern::repairOcrDigits($line);
        // A pathologically long line can exceed the regex engine's limits (preg_split gives false): no fields then.
        $fields = array_map('trim', preg_split(self::FIELD_DELIMITER, $line, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        if (count($fields) >= 2) {
            $result = FieldSplitter::split($fields, $looksLikeStreet, $language);
            if ($result !== null) {
                return $result;
            }
        }

        $result = DigitBoundarySplitter::split($line, $looksLikeStreet, $language, $streetStart);
        if ($result !== null) {
            $result['name'] = self::assumeSurnameFirst($result['name'], $surnameWordCount);
        }

        return $result;
    }

    /** "SMITH John" -> "SMITH, John"; leaves an already-comma'd or too-short name alone. */
    private static function assumeSurnameFirst(string $name, int $surnameWordCount): string
    {
        if (str_contains($name, ',')) {
            return $name;
        }

        $words = Words::split($name);
        if (count($words) <= $surnameWordCount) {
            return $name;
        }

        $surname = implode(' ', array_slice($words, 0, $surnameWordCount));
        $given = implode(' ', array_slice($words, $surnameWordCount));

        return "{$surname}, {$given}";
    }
}
