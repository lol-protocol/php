<?php

namespace PhoneDirectory\Entity;

/** Las palabras que PersonName reconoce al leer un nombre: partículas, conectores, títulos y viudez. Solo datos. */
final class NameWords
{
    public const PARTICLES = ['de', 'del', 'della', 'di', 'da', 'das', 'do', 'dos', 'du', 'van', 'von', 'der', 'den', 'le', 'la', 'los', 'las'];

    // Single-letter connectors collide with middle initials ("John E Smith"), so they only count when the language uses them.
    public const LANGUAGE_CONNECTORS = [
        'es' => ['y'],
        'pt' => ['e'],
        'it' => ['e'],
    ];

    public const LANGUAGE_SURNAME_COUNT = [
        'es' => 2,
        'pt' => 2,
    ];

    // Honorifics stripped from the front of the given name so they don't get parsed as part of it.
    // Bare "M" (French Monsieur) is deliberately excluded: it is indistinguishable from a middle initial.
    public const TITLES = ['mr', 'mrs', 'ms', 'miss', 'dr', 'dra', 'rev', 'capt', 'sr', 'sra', 'srta', 'sta', 'mme', 'mlle', 'herr', 'frau', 'wwe', 'witwe', 'sig', 'sigra'];

    // Two-word "widow of [husband]" markers. The words after the phrase are the husband's name, not the
    // woman's given name; this project doesn't attempt to parse that further, but records that the entry
    // is a widow's rather than silently reading "Vda." itself as a first name.
    public const WIDOW_PHRASES = [
        ['wid', 'of'], ['widow', 'of'],
        ['vda', 'de'], ['viuda', 'de'],
        ['vve', 'de'], ['veuve', 'de'],
        ['ved', 'di'], ['vedova', 'di'],
        ['vva', 'de'], ['viuva', 'de'],
    ];
}
