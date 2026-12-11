<?php

namespace PhoneDirectory;

use PhoneDirectory\Database\DeathMarks;
use PhoneDirectory\Database\EntityPDODatabase;
use PhoneDirectory\Database\EntryRows;
use PhoneDirectory\Database\VisibleEntries;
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
    use DeathMarks;

    private const TABLE_NAME = 'phone_directory';

    private const BASE_COLUMNS = [
        'id' => ['id'],
        'full_name' => ['string', 'NOT NULL'],
        'street' => ['string', 'NOT NULL'],
        'phone_number' => ['string'],
        'record_date' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
        'created_at' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
        'updated_at' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
    ];

    private const ADDED_COLUMNS = [
        'raw_name' => ['text'],
        'language' => ['string'],
        'country_code' => ['country', "NOT NULL DEFAULT 'US'"],
        'zone' => ['string'],
        'city' => ['string'],
        'source_directory_id' => ['string'],
        'source_line' => ['int'],
        'surname_soundex' => ['string'],
        'surname_phonetic' => ['string'],
        'full_name_folded' => ['string'],
        'street_folded' => ['string'],
        'deceased_year' => ['int'],
        'deceased_evidence' => ['text'],
    ];

    /** A death is recorded in a year no earlier than this: nothing in the catalog is older. */
    private const EARLIEST_DEATH_YEAR = 1800;

    private const INDEXED_COLUMNS = [
        'full_name', 'country_code', 'street', 'phone_number', 'source_directory_id',
        'surname_soundex', 'surname_phonetic', 'full_name_folded', 'street_folded',
    ];

    protected function getTableName(): string
    {
        return self::TABLE_NAME;
    }

    protected function tableColumns(): array
    {
        return [self::BASE_COLUMNS, self::ADDED_COLUMNS, self::INDEXED_COLUMNS];
    }

    protected function backfillColumns(): void
    {
        $selectQuery = 'SELECT id, full_name, street FROM ' . self::TABLE_NAME . ' WHERE surname_soundex IS NULL OR full_name_folded IS NULL';
        $updateStmt = <<<SQL
            UPDATE phone_directory
            SET surname_soundex = :surnameSoundex, surname_phonetic = :surnamePhonetic,
                full_name_folded = :fullNameFolded, street_folded = :streetFolded
            WHERE id = :id
            SQL;

        $this->executeWithBackfill($selectQuery, $updateStmt, function (array $row) {
            $entry = new PhoneDirectoryEntry(
                fullName: $row['full_name'],
                countryCode: $this->getDefaultCountryCode(),
                street: $row['street']
            );
            return $this->surnameKeyParams($entry) + $this->foldedSearchParams($entry) + [':id' => $row['id']];
        });
    }

    private function insertSql(): string
    {
        return <<<SQL
        INSERT INTO phone_directory (full_name, raw_name, language, country_code, zone, city, street, phone_number,
            source_directory_id, source_line, surname_soundex, surname_phonetic, full_name_folded, street_folded, record_date)
        VALUES (:fullName, :rawName, :language, :countryCode, :zone, :city, :street, :phoneNumber,
            :sourceDirectoryId, :sourceLine, :surnameSoundex, :surnamePhonetic, :fullNameFolded, :streetFolded, :recordDate)
        SQL;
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
        $this->ensureConnection();

        $stmt = $this->pdo->prepare($this->insertSql());
        $stmt->execute($this->insertParams($entry));

        return $this->validateInsertId($this->pdo->lastInsertId());
    }

    /** @param array<PhoneDirectoryEntry> $entries */
    public function insertBatch(array $entries): int
    {
        return $this->insertManyWithTransaction(
            $entries,
            $this->insertSql(),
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

    /** @return list<PhoneDirectoryEntry> */
    public function findByName(string $name, ?int $limit = null, int $offset = 0): array
    {
        $this->ensureConnection();

        return $this->queryShown(
            $this->dialect->containsCondition('full_name_folded', ':name'),
            [':name' => $this->dialect->containsValue($this->fold($name))],
            'full_name',
            $limit,
            $offset
        );
    }

    /** @return list<PhoneDirectoryEntry> */
    public function findByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        $this->ensureConnection();

        return $this->queryShown(
            $this->dialect->containsCondition('street_folded', ':street'),
            [':street' => $this->dialect->containsValue($this->fold($street))],
            'street, full_name',
            $limit,
            $offset
        );
    }

    public function findByPhone(string $phone): ?PhoneDirectoryEntry
    {
        if (!$this->privacy->hidesLiving()) {
            $row = $this->findOneByPhone($phone);
            return $row ? $this->rowToEntry($row) : null;
        }

        // A number is reused from one edition to the next: the first row may be a hidden 1960 entry
        // and the next an old one that may be shown.
        return $this->queryShown('phone_number = :phone', [':phone' => $phone], 'id')[0] ?? null;
    }

    /** @return list<PhoneDirectoryEntry> */
    public function findBySurnameSound(string $surname, ?string $language = null, ?int $limit = null, int $offset = 0): array
    {
        $root = SurnameKeys::root($surname);
        $soundex = SurnameKeys::soundex($root);
        if ($soundex === null) {
            return [];
        }

        $where = 'surname_soundex = :soundex';
        $params = [':soundex' => $soundex];

        // Language keys are only comparable between entries folded with the same language's rules.
        $phonetic = SurnameKeys::languageKey($root, $language);
        if ($phonetic !== null) {
            $where .= ' OR (language = :language AND surname_phonetic = :phonetic)';
            $params[':language'] = $language;
            $params[':phonetic'] = $phonetic;
        }

        return $this->queryShown($where, $params, 'full_name', $limit, $offset);
    }

    /** @return list<PhoneDirectoryEntry> */
    public function findBySourceDirectory(string $sourceDirectoryId, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryShown('source_directory_id = :source', [':source' => $sourceDirectoryId], 'source_line', $limit, $offset);
    }

    /** @return list<PhoneDirectoryEntry> */
    public function getAll(?int $limit = null, int $offset = 0): array
    {
        return $this->queryShown('1 = 1', [], 'full_name', $limit, $offset);
    }

    /**
     * Saves the entry's fields. It does not touch the deceased mark (markDeceased() and clearDeceased() are the
     * only ways to change it), so editing an entry never publishes or hides a person by accident.
     */
    public function update(PhoneDirectoryEntry $entry): bool
    {
        $this->ensureConnection();
        $this->validateEntityId($entry->getId());

        $sql = <<<SQL
        UPDATE phone_directory
        SET full_name = :fullName, raw_name = :rawName, language = :language, country_code = :countryCode, zone = :zone, city = :city,
            street = :street, phone_number = :phoneNumber, source_directory_id = :sourceDirectoryId, source_line = :sourceLine,
            surname_soundex = :surnameSoundex, surname_phonetic = :surnamePhonetic,
            full_name_folded = :fullNameFolded, street_folded = :streetFolded, updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->entryParams($entry) + [':id' => $entry->getId()]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        return $this->deleteById($id);
    }

    /**
     * @param array{name?: string, street?: string, phone?: string} $criteria
     * @return list<PhoneDirectoryEntry>
     */
    public function search(array $criteria, ?int $limit = null, int $offset = 0): array
    {
        $this->ensureConnection();

        [$where, $params] = $this->buildSearchWhere($criteria, [
            'name' => ['column' => 'full_name_folded', 'contains' => true, 'fold' => true],
            'street' => ['column' => 'street_folded', 'contains' => true, 'fold' => true],
            'phone' => ['column' => 'phone_number'],
        ]);

        if (empty($where)) {
            return $this->getAll($limit, $offset);
        }

        return $this->queryShown(implode(' AND ', $where), $params, 'full_name', $limit, $offset);
    }

    /** @param Row $row */
    protected function rowToEntity(array $row): PhoneDirectoryEntry
    {
        return $this->rowToEntry($row);
    }
}
