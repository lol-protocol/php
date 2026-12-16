<?php

namespace PhoneDirectory\Parser;

/**
 * The first strategy of SingleLineEntrySplitter: the line has strong delimiters, so its fields are the name
 * parts, the street (anywhere among them) and maybe a phone.
 *
 * @phpstan-import-type SplitEntry from SingleLineEntrySplitter
 */
final class FieldSplitter
{
    /**
     * @param string[] $fields
     * @param callable(string): bool $looksLikeStreet
     * @return SplitEntry|null
     */
    public static function split(array $fields, callable $looksLikeStreet, ?string $language): ?array
    {
        $phone = self::phoneField($fields, $language);
        $streetIndex = self::streetIndex($fields, $phone, $looksLikeStreet);

        // A street field is only meaningful with a name field before it in the same record.
        if ($streetIndex === null || $streetIndex === 0) {
            return null;
        }

        $nameFields = [];
        foreach ($fields as $i => $field) {
            if ($i < $streetIndex && $field !== $phone) {
                $nameFields[] = $field;
            }
        }

        $name = implode(', ', $nameFields);
        $street = $fields[$streetIndex];

        // A name with no letters is a house number cut off by its comma ("12, rue de la Paix"), not a name; nor
        // is one with only a number and its suffix ("12 bis, rue de la Paix").
        if (!LineText::hasLetter($name) || preg_match('/^\d+\s*(?:bis|ter|quater)?$/iu', $name) === 1 || $street === '') {
            return null;
        }

        if ($phone === null) {
            [$street, $phone] = self::phoneAtEnd($street, $language);
        }

        $numberLast = in_array($language, StreetRules::NUMBER_LAST_LANGUAGES, true);
        if ($numberLast) {
            [$name, $street] = self::nameWordBeforeStreet($name, $street, $language, $looksLikeStreet);
        } elseif (self::nameWordsBeforeNumber($street, $looksLikeStreet)) {
            return null;
        }

        return ['name' => $name, 'street' => $street, 'phone' => $phone];
    }

    /** @param string[] $fields */
    private static function phoneField(array $fields, ?string $language): ?string
    {
        foreach ($fields as $field) {
            if (PhonePattern::isOnlyAPhoneNumber($field, $language)) {
                return $field;
            }
        }

        return null;
    }

    /**
     * The field that reads as a street by its marker word; failing that, the first one that at least starts with
     * a digit (a street number with no recognized street-type word).
     *
     * @param string[] $fields
     * @param callable(string): bool $looksLikeStreet
     */
    private static function streetIndex(array $fields, ?string $phone, callable $looksLikeStreet): ?int
    {
        foreach ($fields as $i => $field) {
            if ($field !== $phone && $looksLikeStreet($field)) {
                return $i;
            }
        }

        foreach ($fields as $i => $field) {
            if ($field !== $phone && preg_match('/^\d/u', $field)) {
                return $i;
            }
        }

        return null;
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
    private static function nameWordBeforeStreet(string $name, string $street, ?string $language, callable $looksLikeStreet): array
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
        return preg_match('/^([^\d]*\p{L}[^\d]*)\d/u', $street, $before) === 1 && !$looksLikeStreet($before[1]);
    }
}
