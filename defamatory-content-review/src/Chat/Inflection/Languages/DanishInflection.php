<?php

namespace DefamatoryContentReview\Chat\Inflection\Languages;

use DefamatoryContentReview\Chat\Inflection\NordicInflection;

/** Formas regulares del danés: plural (-er, -e, -r), adjetivo (-e, -t) y verbos en -e. Ver NordicInflection. */
final class DanishInflection extends NordicInflection
{
    protected function definite(string $word, array $plurals): array
    {
        $vowel = preg_match('/[aeiouyæøå]$/u', $word) === 1;

        return [$word . ($vowel ? 'n' : 'en'), $word . ($vowel ? 't' : 'et'), ...array_map(fn(string $p): string => $p . 'ne', $plurals)];
    }

    protected function verb(string $word): array
    {
        $stem = str_ends_with($word, 'e') ? substr($word, 0, -1) : $word;

        return [$word, $stem, $stem . 'er', $stem . 'ede', $stem . 'et', $stem . 'ende'];
    }
}
