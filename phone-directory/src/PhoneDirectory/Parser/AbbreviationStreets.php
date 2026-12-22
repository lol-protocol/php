<?php

namespace PhoneDirectory\Parser;

/**
 * Whether a name abbreviation that is also a street word ("Dr.", "St.") makes the line a street: only
 * when the line has a digit, or the abbreviation is not first and not inside a bracket ("John (Dr.)" is
 * a title after a name, not a street).
 */
final class AbbreviationStreets
{
    /** @param array<int, array{string, int}> $matches the abbreviation matches of the line, with their offsets */
    public static function counts(string $line, array $matches): bool
    {
        if (preg_match('/\d/', $line) === 1) {
            return true;
        }

        foreach ($matches as [, $offset]) {
            $before = substr($line, 0, $offset);
            if (trim($before) !== '' && preg_match('/[(\[]$/', $before) !== 1) {
                return true;
            }
        }

        return false;
    }
}
