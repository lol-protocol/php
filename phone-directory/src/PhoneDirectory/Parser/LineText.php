<?php

namespace PhoneDirectory\Parser;

/** Small text checks the line splitters share. */
final class LineText
{
    private const LEADER_CHARS = " \t\n\r\0\x0B.,-\xE2\x80\x93\xE2\x80\x94"; // includes en dash/em dash (UTF-8)

    public static function hasLetter(string $text): bool
    {
        return preg_match('/\p{L}/u', $text) === 1;
    }

    /**
     * Trims the leaders from both ends by character, not by byte: the en dash and em dash are three bytes each,
     * and trim() on the bytes also cut the first two of a character like the typographic apostrophe (E2 80 99),
     * leaving invalid UTF-8 that crashed the name split.
     */
    public static function trimLeaders(string $text): string
    {
        $trimmed = preg_replace('/^[\s\0.,\-\x{2013}\x{2014}]+|[\s\0.,\-\x{2013}\x{2014}]+$/u', '', $text);

        return $trimmed ?? trim($text, self::LEADER_CHARS);
    }
}
