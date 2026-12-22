<?php

namespace PhoneDirectory;

/** Checks on the encoding of the text the parsers and the databases read. */
final class Utf8
{
    /** Whether the text is valid UTF-8 (the parsers skip, and the databases refuse, what is not). */
    public static function valid(string $text): bool
    {
        return mb_check_encoding($text, 'UTF-8');
    }

    /**
     * Whether every string in the record is valid UTF-8 (null and non-string values are skipped).
     *
     * @param array<array-key, mixed> $values
     */
    public static function allValid(array $values): bool
    {
        foreach ($values as $value) {
            if (is_string($value) && !self::valid($value)) {
                return false;
            }
        }

        return true;
    }
}
