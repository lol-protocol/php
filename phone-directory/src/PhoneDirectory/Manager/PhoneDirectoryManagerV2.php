<?php

namespace PhoneDirectory\Manager;

use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;
use PhoneDirectory\PhoneDirectoryDatabaseInterface;
use PhoneDirectory\JuridicalEntityDatabaseInterface;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Entity\JuridicalEntity;

/**
 * @phpstan-import-type ParseError from MultiLanguagePhoneDirectoryParser
 */
class PhoneDirectoryManagerV2
{
    /** Entries parsed and stored per batch by processFile(). */
    public const DEFAULT_BATCH_SIZE = 5000;

    private MultiLanguagePhoneDirectoryParser $parser;
    private PhoneDirectoryDatabaseInterface $naturalDatabase;
    private JuridicalEntityDatabaseInterface $juridicalDatabase;

    public function __construct(
        ?MultiLanguagePhoneDirectoryParser $parser = null,
        ?PhoneDirectoryDatabaseInterface $naturalDatabase = null,
        ?JuridicalEntityDatabaseInterface $juridicalDatabase = null
    ) {
        $this->parser = $parser ?? new MultiLanguagePhoneDirectoryParser();
        $this->naturalDatabase = $naturalDatabase ?? new PhoneDirectoryPDODatabase();
        $this->juridicalDatabase = $juridicalDatabase ?? new JuridicalEntityPDODatabase();
    }

    /**
     * @return array{
     *     file: string,
     *     language: string,
     *     totalParsed: int,
     *     naturalPeople: int,
     *     juridicalEntities: int,
     *     naturalInserted: int,
     *     juridicalInserted: int,
     *     totalInserted: int,
     *     errors: list<ParseError>,
     *     errorCount: int
     * }
     */
    public function processFile(string $filePath, ?string $language = null, bool $clearExisting = false, int $batchSize = self::DEFAULT_BATCH_SIZE): array
    {
        $natural = $this->natural();
        $juridical = $this->juridical();

        if ($clearExisting) {
            $natural->clear();
            $juridical->clear();
        }

        // The file is read and stored $batchSize entries at a time, so memory stays flat however large it is.
        // Each batch is its own transaction: if the import stops half way (a database error), the batches before
        // it stay stored, so a failed import of a big file is re-run with $clearExisting.
        $naturalParsed = 0;
        $juridicalParsed = 0;
        $naturalInserted = 0;
        $juridicalInserted = 0;

        foreach ($this->parser->parseFileInBatches($filePath, $batchSize, $language) as $batch) {
            $naturalPeople = [];
            $juridicalEntities = [];

            foreach ($batch as $item) {
                if ($item['type'] === 'natural') {
                    $naturalPeople[] = $item['entity'];
                } else {
                    $juridicalEntities[] = $item['entity'];
                }
            }

            $naturalParsed += count($naturalPeople);
            $juridicalParsed += count($juridicalEntities);

            if ($naturalPeople !== []) {
                $naturalInserted += $natural->insertBatch($naturalPeople);
            }
            if ($juridicalEntities !== []) {
                $juridicalInserted += $juridical->insertBatch($juridicalEntities);
            }
        }

        return [
            'file' => $filePath,
            'language' => $this->parser->getDetectedLanguage(),
            'totalParsed' => $naturalParsed + $juridicalParsed,
            'naturalPeople' => $naturalParsed,
            'juridicalEntities' => $juridicalParsed,
            'naturalInserted' => $naturalInserted,
            'juridicalInserted' => $juridicalInserted,
            'totalInserted' => $naturalInserted + $juridicalInserted,
            'errors' => $this->parser->getErrors(),
            'errorCount' => count($this->parser->getErrors()),
        ];
    }

    public function addNaturalPerson(PhoneDirectoryEntry $entry): int
    {
        return $this->natural()->insert($entry);
    }

    public function addJuridicalEntity(JuridicalEntity $entity): int
    {
        return $this->juridical()->insert($entity);
    }

    public function getNaturalPerson(int $id): ?PhoneDirectoryEntry
    {
        return $this->natural()->findById($id);
    }

    public function getJuridicalEntity(int $id): ?JuridicalEntity
    {
        return $this->juridical()->findById($id);
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<PhoneDirectoryEntry>
     */
    public function findNaturalPeopleByName(string $name, ?int $limit = null, int $offset = 0): array
    {
        return $this->natural()->findByName($name, $limit, $offset);
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<PhoneDirectoryEntry>
     */
    public function findNaturalPeopleBySurnameSound(string $surname, ?string $language = null, ?int $limit = null, int $offset = 0): array
    {
        return $this->natural()->findBySurnameSound($surname, $language, $limit, $offset);
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<JuridicalEntity>
     */
    public function findJuridicalEntitiesByName(string $name, ?int $limit = null, int $offset = 0): array
    {
        return $this->juridical()->findByBusinessName($name, $limit, $offset);
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<PhoneDirectoryEntry>
     */
    public function findNaturalPeopleByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        return $this->natural()->findByStreet($street, $limit, $offset);
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<JuridicalEntity>
     */
    public function findJuridicalEntitiesByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        return $this->juridical()->findByStreet($street, $limit, $offset);
    }

    /** @return array{natural: list<PhoneDirectoryEntry>, juridical: list<JuridicalEntity>} */
    public function findByStreet(string $street): array
    {
        $natural = $this->findNaturalPeopleByStreet($street);
        $juridical = $this->findJuridicalEntitiesByStreet($street);

        return [
            'natural' => $natural,
            'juridical' => $juridical,
        ];
    }

    public function findNaturalPersonByPhone(string $phone): ?PhoneDirectoryEntry
    {
        return $this->natural()->findByPhone($phone);
    }

    public function findJuridicalEntityByPhone(string $phone): ?JuridicalEntity
    {
        return $this->juridical()->findByPhone($phone);
    }

    /** @return array{natural: PhoneDirectoryEntry|null, juridical: JuridicalEntity|null} */
    public function findByPhone(string $phone): array
    {
        $natural = $this->findNaturalPersonByPhone($phone);
        $juridical = $this->findJuridicalEntityByPhone($phone);

        return [
            'natural' => $natural,
            'juridical' => $juridical,
        ];
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<JuridicalEntity>
     */
    public function findJuridicalEntitiesByType(string $type, ?int $limit = null, int $offset = 0): array
    {
        return $this->juridical()->findByBusinessType($type, $limit, $offset);
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<PhoneDirectoryEntry>
     */
    public function getAllNaturalPeople(?int $limit = null, int $offset = 0): array
    {
        return $this->natural()->getAll($limit, $offset);
    }

    /**
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<JuridicalEntity>
     */
    public function getAllJuridicalEntities(?int $limit = null, int $offset = 0): array
    {
        return $this->juridical()->getAll($limit, $offset);
    }

    /** @return array{natural: list<PhoneDirectoryEntry>, juridical: list<JuridicalEntity>} */
    public function getAll(): array
    {
        return [
            'natural' => $this->getAllNaturalPeople(),
            'juridical' => $this->getAllJuridicalEntities(),
        ];
    }

    /**
     * @param array{name?: string, street?: string, phone?: string} $criteria
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<PhoneDirectoryEntry>
     */
    public function searchNaturalPeople(array $criteria, ?int $limit = null, int $offset = 0): array
    {
        return $this->natural()->search($criteria, $limit, $offset);
    }

    /**
     * @param array{businessName?: string, street?: string, phone?: string, businessType?: string} $criteria
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<JuridicalEntity>
     */
    public function searchJuridicalEntities(array $criteria, ?int $limit = null, int $offset = 0): array
    {
        return $this->juridical()->search($criteria, $limit, $offset);
    }

    public function updateNaturalPerson(PhoneDirectoryEntry $entry): bool
    {
        return $this->natural()->update($entry);
    }

    public function updateJuridicalEntity(JuridicalEntity $entity): bool
    {
        return $this->juridical()->update($entity);
    }

    public function deleteNaturalPerson(int $id): bool
    {
        return $this->natural()->delete($id);
    }

    public function deleteJuridicalEntity(int $id): bool
    {
        return $this->juridical()->delete($id);
    }

    public function getTotalNaturalPeopleCount(): int
    {
        return $this->natural()->count();
    }

    public function getTotalJuridicalEntitiesCount(): int
    {
        return $this->juridical()->count();
    }

    public function getTotalCount(): int
    {
        return $this->getTotalNaturalPeopleCount() + $this->getTotalJuridicalEntitiesCount();
    }

    /** @return array{total: int, natural_people: int, juridical_entities: int, ratio_natural_to_juridical: float|null} */
    public function getStatistics(): array
    {
        $natural = $this->getTotalNaturalPeopleCount();
        $juridical = $this->getTotalJuridicalEntitiesCount();

        return [
            'total' => $natural + $juridical,
            'natural_people' => $natural,
            'juridical_entities' => $juridical,
            'ratio_natural_to_juridical' => $juridical > 0 ? round($natural / $juridical, 2) : null,
        ];
    }

    public function getParser(): MultiLanguagePhoneDirectoryParser
    {
        return $this->parser;
    }

    /** La base de personas, lista para usar: conectada y con su tabla, como en el resto de los métodos. */
    public function getNaturalDatabase(): PhoneDirectoryDatabaseInterface
    {
        return $this->natural();
    }

    /** La base de empresas, lista para usar: conectada y con su tabla. */
    public function getJuridicalDatabase(): JuridicalEntityDatabaseInterface
    {
        return $this->juridical();
    }

    /** La base de personas, conectada y con su tabla (la primera vez que se pide). */
    private function natural(): PhoneDirectoryDatabaseInterface
    {
        if (!$this->naturalDatabase->isConnected()) {
            $this->naturalDatabase->connect();
            $this->naturalDatabase->createTable();
        }

        return $this->naturalDatabase;
    }

    /** La base de empresas, conectada y con su tabla (la primera vez que se pide). */
    private function juridical(): JuridicalEntityDatabaseInterface
    {
        if (!$this->juridicalDatabase->isConnected()) {
            $this->juridicalDatabase->connect();
            $this->juridicalDatabase->createTable();
        }

        return $this->juridicalDatabase;
    }

    public function disconnect(): void
    {
        $this->naturalDatabase->disconnect();
        $this->juridicalDatabase->disconnect();
    }
}
