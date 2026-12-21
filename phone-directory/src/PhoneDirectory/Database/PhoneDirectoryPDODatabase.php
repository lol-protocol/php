<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\PhoneDirectoryDatabaseInterface;
use PhoneDirectory\Database\Tables\PhoneDirectoryTable;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * @extends EntityPDODatabase<PhoneDirectoryEntry>
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 */
class PhoneDirectoryPDODatabase extends EntityPDODatabase implements PhoneDirectoryDatabaseInterface
{
    use EntryRows;
    use VisibleEntries;
    use EntryFinders;
    use DeathMarks;

    /** A death is recorded in a year no earlier than this: nothing in the catalog is older. */
    private const EARLIEST_DEATH_YEAR = 1800;

    protected function getTableName(): string
    {
        return PhoneDirectoryTable::NAME;
    }

    protected function tableColumns(): array
    {
        return [PhoneDirectoryTable::BASE_COLUMNS, PhoneDirectoryTable::ADDED_COLUMNS, PhoneDirectoryTable::INDEXED_COLUMNS];
    }

    protected function backfillColumns(): void
    {
        $this->executeWithBackfill(PhoneDirectoryTable::BACKFILL_SELECT, PhoneDirectoryTable::BACKFILL_UPDATE, function (array $row) {
            $entry = new PhoneDirectoryEntry(
                fullName: $row['full_name'],
                countryCode: $this->getDefaultCountryCode(),
                street: $row['street']
            );
            return $this->surnameKeyParams($entry) + $this->foldedSearchParams($entry) + [':id' => $row['id']];
        });
    }

    /** @return SqlParams */
    private function insertParams(PhoneDirectoryEntry $entry): array
    {
        return $this->entryParams($entry) + [
            ':recordDate' => $this->formatDatetime($entry->getRecordDate()),
        ];
    }

    public function insert(PhoneDirectoryEntry $entry): int
    {
        $stmt = $this->connection()->prepare(PhoneDirectoryTable::INSERT);
        $stmt->execute($this->insertParams($entry));

        return $this->validateInsertId($this->connection()->lastInsertId());
    }

    /** @param array<PhoneDirectoryEntry> $entries */
    public function insertBatch(array $entries): int
    {
        return $this->insertManyWithTransaction(
            $entries,
            PhoneDirectoryTable::INSERT,
            fn ($entity) => $entity instanceof PhoneDirectoryEntry,
            fn (PhoneDirectoryEntry $entry) => $this->insertParams($entry)
        );
    }

    public function findById(int $id): ?PhoneDirectoryEntry
    {
        $row = $this->findOneById($id);
        $entry = $row ? $this->rowToEntry($row) : null;

        if ($entry === null || !$this->privacy->allows($entry)) {
            return null;
        }

        return $this->privacy->showsOnlyBecauseOfDeath($entry) && $this->sharesWithSomeoneAlive($id) ? null : $entry;
    }

    /**
     * Saves the entry's fields. It does not touch the deceased mark (markDeceased() and clearDeceased() are the
     * only ways to change it), so editing an entry never publishes or hides a person by accident.
     */
    public function update(PhoneDirectoryEntry $entry): bool
    {
        $this->validateEntityId($entry->getId());

        $stmt = $this->connection()->prepare(PhoneDirectoryTable::UPDATE);
        $stmt->execute($this->entryParams($entry) + [':id' => $entry->getId()]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        return $this->deleteById($id);
    }

    /** @param Row $row */
    protected function rowToEntity(array $row): PhoneDirectoryEntry
    {
        return $this->rowToEntry($row);
    }
}
