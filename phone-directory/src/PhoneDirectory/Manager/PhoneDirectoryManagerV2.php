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
 * El gestor: reparte el trabajo entre la base de personas y la de empresas. Lo de cada tabla está en
 * NaturalPeopleOperations y JuridicalEntitiesOperations, y la importación de archivos en FileImport.
 */
class PhoneDirectoryManagerV2
{
    use NaturalPeopleOperations;
    use JuridicalEntitiesOperations;
    use FileImport;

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

    /** @return array{natural: list<PhoneDirectoryEntry>, juridical: list<JuridicalEntity>} */
    public function findByStreet(string $street): array
    {
        return [
            'natural' => $this->findNaturalPeopleByStreet($street),
            'juridical' => $this->findJuridicalEntitiesByStreet($street),
        ];
    }

    /** @return array{natural: PhoneDirectoryEntry|null, juridical: JuridicalEntity|null} */
    public function findByPhone(string $phone): array
    {
        return [
            'natural' => $this->findNaturalPersonByPhone($phone),
            'juridical' => $this->findJuridicalEntityByPhone($phone),
        ];
    }

    /** @return array{natural: list<PhoneDirectoryEntry>, juridical: list<JuridicalEntity>} */
    public function getAll(): array
    {
        return [
            'natural' => $this->getAllNaturalPeople(),
            'juridical' => $this->getAllJuridicalEntities(),
        ];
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
        return ReadyDatabase::of($this->naturalDatabase);
    }

    /** La base de empresas, conectada y con su tabla (la primera vez que se pide). */
    private function juridical(): JuridicalEntityDatabaseInterface
    {
        return ReadyDatabase::of($this->juridicalDatabase);
    }

    public function disconnect(): void
    {
        $this->naturalDatabase->disconnect();
        $this->juridicalDatabase->disconnect();
    }
}
