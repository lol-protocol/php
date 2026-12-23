<?php

namespace PhoneDirectory\Parser;

/** Lo común de los patrones que buscan una de varias palabras: sus literales, escapados y unidos con «|». */
final class RegexAlternation
{
    /**
     * `a|b|c` con cada literal escapado para un patrón delimitado por `/`; '' si no hay ninguno.
     *
     * @param iterable<string> $literals
     */
    public static function of(iterable $literals): string
    {
        $quoted = [];
        foreach ($literals as $literal) {
            $quoted[] = preg_quote($literal, '/');
        }

        return implode('|', $quoted);
    }

    /**
     * The words as whole words: not \b, because "c/" ends in a slash and \b only sees a word edge after a letter
     * or digit.
     *
     * @param iterable<string> $words
     */
    public static function wholeWords(iterable $words): string
    {
        return '(?<![\p{L}\d])(?:' . self::of($words) . ')(?![\p{L}\d])';
    }
}
