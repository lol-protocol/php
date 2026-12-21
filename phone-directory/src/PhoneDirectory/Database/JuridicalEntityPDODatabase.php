<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\JuridicalEntityDatabaseInterface;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Database\Tables\JuridicalEntitiesTable;

/**
 * @extends EntityPDODatabase<JuridicalEntity>
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 */
class JuridicalEntityPDODatabase extends EntityPDODatabase implements JuridicalEntityDatabaseInterface
{
    use BusinessRows;
    use PublishableMarks;
    use BusinessFinders;

    protected function getTableName(): string
    {
        return JuridicalEntitiesTable::NAME;
    }

    protected function tableColumns(): array
    {
        return [JuridicalEntitiesTable::BASE_COLUMNS, JuridicalEntitiesTable::ADDED_COLUMNS, JuridicalEntitiesTable::INDEXED_COLUMNS];
    }

    protected function backfillColumns(): void
    {
        $this->executeWithBackfill(JuridicalEntitiesTable::BACKFILL_SELECT, JuridicalEntitiesTable::BACKFILL_UPDATE, function (array $row) {
            $entity = new JuridicalEntity(
                businessName: $row['business_name'],
                street: $row['street'],
                countryCode: $this->getDefaultCountryCode()
            );
            return $this->foldedSearchParams($entity) + [':id' => $row['id']];
        });
    }

    /** @return SqlParams */
    private function insertParams(JuridicalEntity $entity): array
    {
        return $this->entityParams($entity) + [
            ':recordDate' => $this->formatDatetime($entity->getRecordDate()),
        ];
    }

    public function insert(JuridicalEntity $entity): int
    {
        $stmt = $this->connection()->prepare(JuridicalEntitiesTable::INSERT);
        $stmt->execute($this->insertParams($entity));

        return $this->validateInsertId($this->connection()->lastInsertId());
    }

    /** @param array<JuridicalEntity> $entities */
    public function insertBatch(array $entities): int
    {
        return $this->insertManyWithTransaction(
            $entities,
            JuridicalEntitiesTable::INSERT,
            fn ($entity) => $entity instanceof JuridicalEntity,
            fn (JuridicalEntity $entity) => $this->insertParams($entity)
        );
    }

    public function findById(int $id): ?JuridicalEntity
    {
        $row = $this->findOneById($id);

        return $row ? $this->shown([$row])[0] ?? null : null;
    }

    public function update(JuridicalEntity $entity): bool
    {
        $this->validateEntityId($entity->getId());

        $stmt = $this->connection()->prepare(JuridicalEntitiesTable::UPDATE);
        $stmt->execute($this->entityParams($entity) + [':id' => $entity->getId()]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        return $this->deleteById($id);
    }

    /**
     * The businesses matching $where that this reader may see; with $limit, one page of them, counted over what the
     * reader may see (a visitor does not see the businesses that carry a living person's name).
     *
     * @param SqlParams $params
     * @return list<JuridicalEntity>
     */
    protected function queryShown(string $where, array $params, string $orderBy, ?int $limit = null, int $offset = 0): array
    {
        return $this->fetchPage($where, $params, $orderBy, $limit, $offset, $this->privacy->hidesLiving(), fn(array $rows) => $this->shown($rows));
    }

    /**
     * @param list<Row> $rows
     * @return list<JuridicalEntity>
     */
    private function shown(array $rows): array
    {
        return $this->privacy->filterBusinesses(array_map([$this, 'rowToEntity'], $rows));
    }
}
