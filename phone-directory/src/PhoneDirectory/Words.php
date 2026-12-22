<?php

namespace PhoneDirectory;

/** Splitting a text into words and writing a word in Title Case, as the names and the surname keys need. */
final class Words
{
    /**
     * The words of a text, split on any run of whitespace; empty for an empty text or one that is not UTF-8.
     *
     * @return list<string>
     */
    public static function split(string $text): array
    {
        return preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /** "GARCÍA" and "garcía" both give "García". */
    public static function title(string $word): string
    {
        return mb_convert_case(mb_strtolower($word, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
}
