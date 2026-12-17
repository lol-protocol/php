<?php

namespace DefamatoryContentReview\Chat\Inflection\Support;

/** Lo que repiten los plurales de las lenguas romances: la palabra, sus plurales según una regla, sin repetir. */
final class PluralForms
{
    /**
     * @param array<int,string> $singulars
     * @param callable(string):array<int,string> $plurals los plurales de una palabra, sin ella
     * @return array<int,string>
     */
    public static function of(array $singulars, callable $plurals): array
    {
        $forms = [];
        foreach ($singulars as $word) {
            array_push($forms, $word, ...$plurals($word));
        }

        return array_values(array_unique($forms));
    }
}
