<?php

namespace PhoneDirectory\Manager;

use PhoneDirectory\Entity\JuridicalEntity;

/**
 * Lo que el gestor hace con las empresas (jurídicas): lo mismo que NaturalPeopleOperations, para la otra tabla.
 * Las usa PhoneDirectoryManagerV2, que aporta juridical(): la base lista para usar.
 */
trait JuridicalEntitiesOperations
{
    public function addJuridicalEntity(JuridicalEntity $entity): int
    {
        return $this->juridical()->insert($entity);
    }

    public function getJuridicalEntity(int $id): ?JuridicalEntity
    {
        return $this->juridical()->findById($id);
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
     * @return list<JuridicalEntity>
     */
    public function findJuridicalEntitiesByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        return $this->juridical()->findByStreet($street, $limit, $offset);
    }

    public function findJuridicalEntityByPhone(string $phone): ?JuridicalEntity
    {
        return $this->juridical()->findByPhone($phone);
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
     * @return list<JuridicalEntity>
     */
    public function getAllJuridicalEntities(?int $limit = null, int $offset = 0): array
    {
        return $this->juridical()->getAll($limit, $offset);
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

    public function updateJuridicalEntity(JuridicalEntity $entity): bool
    {
        return $this->juridical()->update($entity);
    }

    public function deleteJuridicalEntity(int $id): bool
    {
        return $this->juridical()->delete($id);
    }

    public function getTotalJuridicalEntitiesCount(): int
    {
        return $this->juridical()->count();
    }
}
