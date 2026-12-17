<?php

namespace PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * What a reader may see of the people in a directory who may still be alive.
 *
 * A directory entry carries a name, an address and a phone number, and no birth date. What it does
 * tell is when the directory was published, and a subscriber was an adult then: nobody in a
 * directory of year Y is taken to be younger than MINIMUM_SUBSCRIBER_AGE in Y, so the youngest they
 * can be is born in Y - 18. That person is presumed alive until LIVING_YEARS (110) years after birth,
 * the same line `url-routing`'s Privacidad draws, so an entry is old enough to show only when
 * Y - 18 + 110 is already in the past. In 2026 that is every directory up to 1933: the whole
 * 1934-1975 half of the catalog is hidden from a visitor.
 *
 * One thing lifts that: a person recorded as dead (PhoneDirectoryEntry::getDeceasedYear()) is no longer
 * someone who "may be alive", whatever year the directory came out. Only the owner of the database can
 * record a death, and has to say where it is documented (PhoneDirectoryPDODatabase::markDeceased()).
 * A recorded death does not show its entry to a visitor while another entry that may be alive (a relative)
 * has the same phone number or the same address: the entry would give that person's contact details.
 *
 * An entry whose directory has no known year (no source, an id outside the catalog that embeds no
 * year) is hidden too. `url-routing` goes the other way for people with no dates, because hiding every
 * undated ancestor would hollow out a catalog of the dead; here the data is contact details, and a
 * mistake publishes a living person's phone number.
 *
 * Two views, as in `url-routing`:
 *  - forVisitors(): what may be published. It is the default of every class that returns entries, so
 *    forgetting to say who is asking hides too much, never too little.
 *  - forOwner(): everything, for whoever holds the database (the command-line tool, a local analysis).
 *
 * A business (JuridicalEntity) is not a person, but one named after a person ("Panadería Juan Pérez")
 * gives that person's name, address and phone all the same: it is hidden on the same terms as a person
 * when its name holds a given name (GivenNames), and shown otherwise (issue #233).
 */
final class Privacy
{
    /** Someone born less than this many years ago may still be alive. */
    public const LIVING_YEARS = 110;

    /** A directory lists adult subscribers: nobody in one is taken to be younger than this when it came out. */
    public const MINIMUM_SUBSCRIBER_AGE = 18;

    /**
     * @param int|null $latestPublishableYear the latest directory year whose entries may be shown; null
     *        means nothing is hidden (the owner). One field, so "hides" and "has a limit" cannot disagree.
     */
    private function __construct(
        private readonly ?int $latestPublishableYear,
        private readonly PhoneDirectoryCatalog $catalog,
    ) {
    }

    /**
     * What a visitor sees. $today exists so tests do not depend on the date they run on.
     */
    public static function forVisitors(?\DateTimeImmutable $today = null, ?PhoneDirectoryCatalog $catalog = null): self
    {
        $today ??= new \DateTimeImmutable('today');

        // Y - 18 + 110 < this year, by whole years: a directory from the last day of Y could list
        // someone who turned 18 that day, so a year that merely equals the limit is not old enough.
        $latest = (int) $today->format('Y') - (self::LIVING_YEARS - self::MINIMUM_SUBSCRIBER_AGE) - 1;

        return new self($latest, $catalog ?? new PhoneDirectoryCatalog());
    }

    /** What the owner of the database sees: everything. */
    public static function forOwner(): self
    {
        return new self(null, new PhoneDirectoryCatalog());
    }

    public function hidesLiving(): bool
    {
        return $this->latestPublishableYear !== null;
    }

    /** The latest directory year whose entries may be shown; null when nothing is hidden. */
    public function latestPublishableYear(): ?int
    {
        return $this->latestPublishableYear;
    }

    /**
     * The catalog's directories too recent to show, so a database can leave their rows out in SQL instead of
     * fetching them to drop them here. Empty for the owner. Ids outside the catalog are not in it: their
     * year comes from the id itself (PhoneDirectoryCatalog::yearOfDirectory), and mayBeAlive() still decides.
     *
     * @return list<string>
     */
    public function hiddenCatalogDirectories(): array
    {
        return $this->catalogDirectories(fn(int $year, int $latest) => $year > $latest);
    }

    /**
     * The catalog's directories old enough to show: the entries in them are not someone who may be alive.
     * Empty for the owner. Anything else (a too-recent directory, none, an id outside the catalog) counts as
     * possibly alive when a database looks for relatives of a person recorded as dead.
     *
     * @return list<string>
     */
    public function shownCatalogDirectories(): array
    {
        return $this->catalogDirectories(fn(int $year, int $latest) => $year <= $latest);
    }

    /**
     * Whether the entry is shown only because a death was recorded: its directory is too recent (or has no
     * year), so without the mark it would be hidden. An entry from an old directory is shown anyway, and a
     * relative with the same phone number in a later edition changes nothing about it.
     */
    public function showsOnlyBecauseOfDeath(PhoneDirectoryEntry $entry): bool
    {
        $latest = $this->latestPublishableYear;
        if ($latest === null || $entry->getDeceasedYear() === null) {
            return false;
        }

        return $this->tooRecent($entry->getSourceDirectoryId(), $latest);
    }

    /** Whether the person in this entry may still be alive, and so must not be shown. */
    public function mayBeAlive(PhoneDirectoryEntry $entry): bool
    {
        $latest = $this->latestPublishableYear;
        if ($latest === null || $entry->getDeceasedYear() !== null) {
            return false;
        }

        return $this->tooRecent($entry->getSourceDirectoryId(), $latest);
    }

    /**
     * Whether this business is named after someone who may still be alive, and so must not be shown: its
     * name (or legal name) holds a given name and its directory is not old enough, or has no known year.
     * A business the owner has marked publishable (with the evidence that it is not a person's name) is shown.
     */
    public function mayNameALivingPerson(JuridicalEntity $business): bool
    {
        $latest = $this->latestPublishableYear;
        if ($latest === null || $business->isMarkedPublishable()) {
            return false;
        }

        if (!GivenNames::appearsIn($business->getBusinessName() . ' ' . ($business->getLegalName() ?? ''))) {
            return false;
        }

        return $this->tooRecent($business->getSourceDirectoryId(), $latest);
    }

    /**
     * The businesses that may be shown, in their order.
     *
     * @param iterable<JuridicalEntity> $businesses
     * @return list<JuridicalEntity>
     */
    public function filterBusinesses(iterable $businesses): array
    {
        $shown = [];
        foreach ($businesses as $business) {
            if (!$this->mayNameALivingPerson($business)) {
                $shown[] = $business;
            }
        }

        return $shown;
    }

    public function allows(PhoneDirectoryEntry $entry): bool
    {
        return !$this->mayBeAlive($entry);
    }

    /**
     * The entries that may be shown, in their order.
     *
     * @param iterable<PhoneDirectoryEntry> $entries
     * @return list<PhoneDirectoryEntry>
     */
    public function filter(iterable $entries): array
    {
        $shown = [];
        foreach ($entries as $entry) {
            if ($this->allows($entry)) {
                $shown[] = $entry;
            }
        }

        return $shown;
    }

    /** Whether the directory is too recent to show, or has no known year. */
    private function tooRecent(?string $directoryId, int $latest): bool
    {
        $year = $this->catalog->yearOfDirectory($directoryId);

        return $year === null || $year > $latest;
    }

    /**
     * The catalog's directory ids whose year satisfies $test(year, latestPublishableYear); none for the owner.
     *
     * @param callable(int, int): bool $test
     * @return list<string>
     */
    private function catalogDirectories(callable $test): array
    {
        $latest = $this->latestPublishableYear;
        if ($latest === null) {
            return [];
        }

        $ids = [];
        foreach ($this->catalog->getAll() as $id => $directory) {
            if ($test($directory['year'], $latest)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
