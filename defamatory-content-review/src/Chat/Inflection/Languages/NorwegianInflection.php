<?php

namespace DefamatoryContentReview\Chat\Inflection\Languages;

use DefamatoryContentReview\Chat\Inflection\NordicInflection;

/** Formas regulares del noruego: plural (-er, -e, -r), adjetivo (-e, -t) y verbos en -e. Ver NordicInflection. */
final class NorwegianInflection extends NordicInflection
{
    protected function definite(string $word, array $plurals): array
    {
        $vowel = preg_match('/[aeiouyæøå]$/u', $word) === 1;
        $feminine = str_ends_with($word, 'e') ? [substr($word, 0, -1) . 'a'] : (str_ends_with($word, 'a') ? [] : [$word . 'a']);

        return [$word . ($vowel ? 'n' : 'en'), $word . ($vowel ? 't' : 'et'), ...$feminine, ...array_map(fn(string $p): string => str_ends_with($p, 'er') ? substr($p, 0, -2) . 'ene' : $p . 'ne', $plurals)];
    }

    protected function verb(string $word): array
    {
        $stem = str_ends_with($word, 'e') ? substr($word, 0, -1) : $word;

        return [$word, $stem, $stem . 'er', $stem . 'et', $stem . 'a', $stem . 'ende'];
    }
}
