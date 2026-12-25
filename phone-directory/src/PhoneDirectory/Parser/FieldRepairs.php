<?php

namespace PhoneDirectory\Parser;

/**
 * Los arreglos que FieldSplitter hace cuando la línea trae comas pero no donde debía: el teléfono pegado a la calle y
 * las palabras del nombre que cayeron en el campo de la calle. Solo los usa FieldSplitter.
 */
trait FieldRepairs
{
    /**
     * The street with the English dwelling that its own comma or semicolon cut off ("12 Oak St; Apt 3" gives
     * "12 Oak St, Apt 3"; "RR 2, Box 14" stays whole). A street that already carries the phone is left alone.
     */
    private static function withDwelling(string $street, ?string $next, ?string $phone, ?string $language): string
    {
        if ($next === null || $next === $phone || !in_array($language, [null, 'en'], true)
            || preg_match(PhonePattern::regexFor($language), $street) === 1) {
            return $street;
        }

        $joined = "{$street}, {$next}";

        return StreetFallback::dwelling($next) !== null || StreetFallback::wholeAddress($joined, 'en') !== null ? $joined : $street;
    }

    /**
     * A phone at the end of the street field ("Calle Mayor 12 91 234 56 78", after "GARCÍA LÓPEZ, Juan"):
     * the line had commas, but not around the phone.
     *
     * @return array{string, string|null} The street without the phone, and the phone
     */
    private static function phoneAtEnd(string $street, ?string $language): array
    {
        if (preg_match(PhonePattern::regexFor($language), $street, $m, PREG_OFFSET_CAPTURE) === 1
            && $m[0][1] + strlen($m[0][0]) === strlen($street) && trim(substr($street, 0, $m[0][1])) !== '') {
            return [trim(substr($street, 0, $m[0][1])), $m[0][0]];
        }

        return [$street, null];
    }

    /**
     * Where the house number comes last, a lone word before the street word ("Juan Calle Mayor 12", after
     * "GARCÍA LÓPEZ,") is the rest of the name.
     *
     * @param callable(string): bool $looksLikeStreet
     * @return array{string, string} The name and the street
     */
    private static function nameWordBeforeStreet(string $name, string $street, string $language, callable $looksLikeStreet): array
    {
        if (preg_match('/^(\p{L}+)\s+(\S.*)$/u', $street, $parts) === 1
            && !$looksLikeStreet($parts[1]) && StreetRules::hasStreetWord($parts[2], $language)) {
            return [$name . ', ' . $parts[1], $parts[2]];
        }

        return [$name, $street];
    }

    /**
     * Where the house number comes first, a "street" field that opens with words before its number
     * ("John 12 Oak Street 555-123-4567", after "SMITH,") holds the rest of the name too: the digit boundary
     * splits it right.
     *
     * @param callable(string): bool $looksLikeStreet
     */
    private static function nameWordsBeforeNumber(string $street, callable $looksLikeStreet): bool
    {
        return preg_match('/^([^\d]*\p{L}[^\d]*)\d/u', $street, $before) === 1 && !$looksLikeStreet($before[1])
            && StreetFallback::wholeAddress($street, 'en') === null;
    }
}
