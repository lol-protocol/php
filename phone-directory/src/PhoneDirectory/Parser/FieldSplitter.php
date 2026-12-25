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
    use FieldRepairs;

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
        $street = self::withDwelling($fields[$streetIndex], $fields[$streetIndex + 1] ?? null, $phone, $language);

        // A name with no letters is a house number cut off by its comma ("12, rue de la Paix"), not a name; nor
        // is one with only a number and its suffix ("12 bis, rue de la Paix").
        if (!LineText::hasLetter($name) || preg_match('/^\d+\s*(?:bis|ter|quater)?$/iu', $name) === 1 || $street === '') {
            return null;
        }

        if ($phone === null) {
            [$street, $phone] = self::phoneAtEnd($street, $language);
        }

        if ($language !== null && in_array($language, StreetRules::NUMBER_LAST_LANGUAGES, true)) {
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
}
