<?php

namespace PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Proposes which entries in different directories are probably the same person.
 *
 * Candidates share a surname sound (Soundex), a country, and come from different source directories.
 * Given names must not contradict each other; everything else adds evidence to a 0-1 score. A different
 * street lowers the score but does not rule a link out, since families moved between editions.
 */
final class RecordLinker
{
    use LinkScoring;

    private const WEIGHT_SAME_SURNAME = 0.3;
    private const WEIGHT_SIMILAR_SURNAME = 0.15;
    private const WEIGHT_SAME_GIVEN_NAME = 0.3;
    private const WEIGHT_MATCHING_INITIAL = 0.15;
    private const WEIGHT_SAME_STREET = 0.25;
    private const WEIGHT_SAME_PHONE = 0.15;

    private PhoneDirectoryCatalog $catalog;
    private float $minimumScore;
    private Privacy $privacy;

    /**
     * @param Privacy|null $privacy who is asking: by default a visitor, for whom a link never involves an
     *        entry that may be a living person. Joining a person's entries from two editions builds a
     *        profile (where they lived, and when) that neither directory had by itself, so it is held to
     *        the same rule as the entries. Pass Privacy::forOwner() to link everything.
     */
    public function __construct(?PhoneDirectoryCatalog $catalog = null, float $minimumScore = 0.5, ?Privacy $privacy = null)
    {
        $this->catalog = $catalog ?? new PhoneDirectoryCatalog();
        $this->minimumScore = $minimumScore;
        $this->privacy = $privacy ?? Privacy::forVisitors(catalog: $this->catalog);
    }

    /**
     * @param PhoneDirectoryEntry[] $entries entries from two or more source directories
     * @return RecordLink[] highest score first
     */
    public function link(array $entries): array
    {
        $blocks = [];
        foreach ($this->privacy->filter($entries) as $entry) {
            $surnameKey = SurnameKeys::soundex($entry->getPersonName()->getSurnameRoot());
            $givenName = LinkText::normalize($entry->getFirstName());
            if ($surnameKey === null || $givenName === '' || $entry->getSourceDirectoryId() === null) {
                continue;
            }

            // compare() only ever links entries whose given names share a first letter (either they
            // match outright, or one is an initial matching the other's first letter), so blocking on
            // that letter too splits a common-surname block into much smaller pieces without discarding
            // any pair that could have linked.
            $blocks[$entry->getCountryCode() . ':' . $surnameKey . ':' . $givenName[0]][] = new LinkCandidate($entry, $givenName);
        }

        $links = [];
        foreach ($blocks as $block) {
            $count = count($block);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $link = $this->compare($block[$i], $block[$j], $this->minimumScore);
                    if ($link !== null) {
                        $links[] = $link;
                    }
                }
            }
        }

        usort($links, fn(RecordLink $a, RecordLink $b) => $b->score <=> $a->score);

        return $links;
    }
}
