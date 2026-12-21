<?php

namespace PhoneDirectory;

/**
 * Common given names in the six languages the parser reads, to tell a business named after a person
 * ("Panadería Juan Pérez", "Chez Marie", "Hans Müller GmbH") from one that is not ("Restaurante Siglo 21",
 * "ACME Corp"). Privacy hides the first kind like a person who may be alive (see Privacy::mayNameALivingPerson).
 *
 * The lists hold the names most common among adults in 1930-1975, the years of the catalog's directories,
 * folded as TextFolding::fold() does (lowercase, no accents). They are checked all together, whatever the
 * business's country: a directory lists immigrants too, and a name from another list showing up in a business
 * name is still a person's name.
 *
 * It also knows the most common surnames of each language (SURNAMES), so a business named only after a surname
 * ("Panadería Pérez") is hidden too, and it skips a name that follows a saint's title ("Farmacia San José",
 * "Hotel Santa María"): that business is named after a saint, not after a person. Both are heuristics.
 *
 * What it still misses: a surname or a given name that is not on the lists. The surname lists leave out the
 * ones that are also everyday words ("Flores", "Torres", "Costa", "Miller", "Baker"), because hiding "Hotel
 * Torres del Paine" for them would hide too much; so "Panadería Torres" is shown. What it still hides too much:
 * a business whose name holds a word that is also a given name without a saint's title ("Florería Rosa").
 * Hiding too much is the side to err on, as everywhere in Privacy. The saint's title is the one place where it
 * hides less: a person's business named "Ferretería San José" because the owner is José is shown (issue #233).
 */
final class GivenNames
{
    /** @var array<string, true>|null every given name and surname of every list, as keys */
    private static ?array $all = null;

    /**
     * Whether $text holds a given name or a common surname as a whole word, ignoring case and accents, unless
     * that word comes right after a saint's title.
     */
    public static function appearsIn(string $text): bool
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            return false;
        }

        $names = self::all();
        $previous = null;
        foreach (preg_split('/[^\p{L}]+/u', TextFolding::fold($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (isset($names[$word]) && !in_array($previous, GivenNameLists::SAINT_TITLES, true)) {
                return true;
            }
            $previous = $word;
        }

        return false;
    }

    /** @return array<string, true> */
    private static function all(): array
    {
        if (self::$all === null) {
            self::$all = [];
            foreach ([GivenNameLists::NAMES, GivenNameLists::SURNAMES] as $lists) {
                foreach ($lists as $names) {
                    self::$all += array_fill_keys($names, true);
                }
            }
        }

        return self::$all;
    }
}
