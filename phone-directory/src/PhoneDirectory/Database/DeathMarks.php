<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\PhoneDirectoryCatalog;

/**
 * Recording and taking back a death on an entry (owner only), for PhoneDirectoryPDODatabase.
 *
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 */
trait DeathMarks
{
    /**
     * Records that the person in this entry died in $year, so a visitor may see it whatever year the directory
     * came out (see Privacy). A wrong mark publishes a living person's address and phone number, so it asks for
     * what a second person needs to check it: where the death is documented ($evidence: an obituary, a death
     * certificate, a family book) and a year that fits the directory it comes from.
     *
     * Only the owner of the database can do this: a database opened for visitors refuses.
     *
     * @return bool false when there is no such entry
     * @throws \LogicException If this database was opened for visitors
     * @throws \InvalidArgumentException If $evidence is empty or too long, or $year is not plausible
     */
    public function markDeceased(int $id, int $year, string $evidence): bool
    {
        $this->requireOwner('record a death');

        $evidence = $this->checkedEvidence($evidence, 'Say where the death is documented (an obituary, a death certificate): without it nobody can check the mark');

        $this->validateEntityId($id);
        $row = $this->findOneById($id);
        if ($row === null) {
            return false;
        }

        $this->assertPlausibleDeathYear($year, isset($row['source_directory_id']) ? (string) $row['source_directory_id'] : null);

        return $this->updateColumns($id, ['deceased_year' => $year, 'deceased_evidence' => $evidence]);
    }

    /**
     * Takes the mark back: the entry goes back to following the directory's year.
     *
     * @return bool false when there is no such entry
     * @throws \LogicException If this database was opened for visitors
     */
    public function clearDeceased(int $id): bool
    {
        $this->requireOwner('take back a death');

        $this->validateEntityId($id);

        return $this->updateColumns($id, ['deceased_year' => null, 'deceased_evidence' => null]);
    }

    /**
     * Where the death of this entry's person is documented, or null when none is recorded. The text is not part
     * of the entry (it may name relatives), so it is only for the owner.
     *
     * @throws \LogicException If this database was opened for visitors
     */
    public function getDeceasedEvidence(int $id): ?string
    {
        $this->requireOwner('read the evidence of a death');

        $row = $this->findOneById($id);

        return isset($row['deceased_evidence']) ? (string) $row['deceased_evidence'] : null;
    }

    /**
     * A person is listed in a directory a year before it comes out at the earliest, so a death earlier than that
     * is a different person (a namesake) or a typo. Nor can it be in the future.
     */
    private function assertPlausibleDeathYear(int $year, ?string $directoryId): void
    {
        $thisYear = (int) date('Y');
        if ($year < self::EARLIEST_DEATH_YEAR || $year > $thisYear) {
            throw new \InvalidArgumentException("The year of death must be between " . self::EARLIEST_DEATH_YEAR . " and {$thisYear}, not {$year}");
        }

        $directoryYear = (new PhoneDirectoryCatalog())->yearOfDirectory($directoryId);
        if ($directoryYear !== null && $year < $directoryYear - 1) {
            throw new \InvalidArgumentException("The entry is from the {$directoryYear} directory: a death in {$year} would be a different person");
        }
    }
}
