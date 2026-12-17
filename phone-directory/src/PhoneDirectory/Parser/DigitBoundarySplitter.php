<?php

namespace PhoneDirectory\Parser;

/**
 * The second strategy of SingleLineEntrySplitter: no delimiters between the fields, so the first digit left
 * once the phone number is removed starts the street (or, where the house number comes last, ends it).
 *
 * @phpstan-import-type SplitEntry from SingleLineEntrySplitter
 */
final class DigitBoundarySplitter
{
    /**
     * @param (callable(string): ?int)|null $streetStart
     * @return SplitEntry|null
     */
    public static function split(string $line, callable $looksLikeStreet, ?string $language, ?callable $streetStart): ?array
    {
        $rest = $line;
        $phone = null;

        if (preg_match(PhonePattern::regexFor($language), $line, $match, PREG_OFFSET_CAPTURE)) {
            $phone = $match[0][0];
            $offset = $match[0][1];
            // A line that opens with the phone ("555-123-4567 ext. 12") is the end of a record, not a whole one.
            if (!LineText::hasLetter(substr($line, 0, $offset))) {
                return null;
            }
            $rest = substr($line, 0, $offset) . substr($line, $offset + strlen($phone));
        }

        if (!preg_match('/\d.*/us', $rest, $tail, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $name = LineText::trimLeaders(substr($rest, 0, $tail[0][1]));
        $street = LineText::trimLeaders($tail[0][0]);

        $cut = $streetStart !== null && $name !== '' ? $streetStart($name) : null;
        if ($cut !== null && $cut > 0 && $cut < strlen($name)) {
            $street = substr($name, $cut) . ' ' . $street;
            $name = LineText::trimLeaders(substr($name, 0, $cut));
        }

        if ($name === '' || $street === '') {
            return null;
        }

        // With no phone and no recognized street word, a bare "word + number" is too ambiguous to split
        // out of its surrounding lines (it could be a continuation line, not a self-contained record).
        if ($phone === null && !$looksLikeStreet($street)) {
            return null;
        }

        return ['name' => $name, 'street' => $street, 'phone' => $phone];
    }
}
