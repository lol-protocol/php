<?php

namespace PhoneDirectory;

use DefamatoryContentReview\Normalization\AccentFolding;
use PhoneDirectory\Exception\InvalidEncodingException;

final class TextFolding
{
    /**
     * Latin letters with a mark that AccentFolding leaves as they are, by base letter: the Romanian ș and ț (not the
     * Turkish ş), the Latvian ģ, ķ, ļ and ņ, the Welsh ŵ... Without them, the Soundex of «Șerban» lost its first letter.
     * They live here and not in AccentFolding because there they would change what the word lists match.
     */
    private const MORE_MARKED_LETTERS = [
        'a' => 'ǎǟǡǻȁȃȧ',
        'c' => 'ĉċ',
        'e' => 'ĕȅȇȩ',
        'g' => 'ĝġģǧǵ',
        'h' => 'ĥȟ',
        'i' => 'ĩĭǐȉȋ',
        'j' => 'ĵǰ',
        'k' => 'ķǩ',
        'l' => 'ļ',
        'n' => 'ņǹ',
        'o' => 'ŏơǒǫǭȍȏȫȭȯȱ',
        'r' => 'ŗȑȓ',
        's' => 'ŝș',
        't' => 'ț',
        'u' => 'ũŭưǔǖǘǚǜȕȗ',
        'w' => 'ŵ',
        'y' => 'ŷȳ',
    ];

    /** @var array<string, string> each letter of MORE_MARKED_LETTERS to its base; built once */
    private static array $bases = [];

    /**
     * Lowercase and strip accents so "García" and "garcia" compare equal.
     *
     * The input is validated before transforming it: mb_strtolower() silently replaces invalid
     * bytes with '?', so checking afterwards would never catch non-UTF-8 input.
     *
     * @throws InvalidEncodingException If the text is not valid UTF-8
     */
    public static function fold(string $text): string
    {
        if (!Utf8::valid($text)) {
            throw new InvalidEncodingException('Invalid UTF-8 encoding in text');
        }

        $folded = self::lowerWithoutMarks($text);

        if (!Utf8::valid($folded)) {
            throw new InvalidEncodingException('Invalid UTF-8 encoding in text after accent folding');
        }

        return $folded;
    }

    /** Same as fold() for a text that may have been cut in the middle of a character: it never throws. */
    public static function lowerWithoutMarks(string $text): string
    {
        if (self::$bases === []) {
            foreach (self::MORE_MARKED_LETTERS as $base => $letters) {
                self::$bases += array_fill_keys(mb_str_split($letters, 1, 'UTF-8'), $base);
            }
        }

        // Lo invisible no se busca: sin la marca BOM, el guion blando y los de ancho cero («Mar​tín»), y con la marca de
        // acento suelta de un texto descompuesto («e» + U+0301) pegada a su letra, la letra y su acento valen lo mismo.
        $lower = mb_strtolower($text, 'UTF-8');
        $lower = preg_replace(['/[\x{00AD}\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '/(?<=\p{Latin})\p{Mn}+/u'], '', $lower) ?? $lower;
        $folded = strtr(AccentFolding::fold($lower), self::$bases);

        // Y los blancos (tabulador, espacio duro, dobles) valen un solo espacio, sin blancos a los lados.
        return trim(preg_replace('/[\s\p{Z}]+/u', ' ', $folded) ?? $folded);
    }
}
