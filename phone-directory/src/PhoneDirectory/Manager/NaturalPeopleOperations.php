<?php

namespace PhoneDirectory\Manager;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Lo que el gestor hace con las personas (naturales): agregar, buscar, listar, actualizar, borrar y contar.
 * Las usa PhoneDirectoryManagerV2, que aporta natural(): la base lista para usar.
 */
trait NaturalPeopleOperations
{
    public function addNaturalPerson(PhoneDirectoryEntry $entry): int
    {
        return $this->natural()->insert($entry);
    }

    public function getNaturalPerson(int $id): ?PhoneDirectoryEntry
    {
        return $this->natural()->findById($id);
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
     * @return list<PhoneDirectoryEntry>
     */
    public function findNaturalPeopleByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        return $this->natural()->findByStreet($street, $limit, $offset);
    }

    public function findNaturalPersonByPhone(string $phone): ?PhoneDirectoryEntry
    {
        return $this->natural()->findByPhone($phone);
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
     * @param array{name?: string, street?: string, phone?: string} $criteria
     * @param int|null $limit The most to return; null for all
     * @param int $offset How many of what the reader may see to skip first
     * @return list<PhoneDirectoryEntry>
     */
    public function searchNaturalPeople(array $criteria, ?int $limit = null, int $offset = 0): array
    {
        return $this->natural()->search($criteria, $limit, $offset);
    }

    public function updateNaturalPerson(PhoneDirectoryEntry $entry): bool
    {
        return $this->natural()->update($entry);
    }

    public function deleteNaturalPerson(int $id): bool
    {
        return $this->natural()->delete($id);
    }

    public function getTotalNaturalPeopleCount(): int
    {
        return $this->natural()->count();
    }
}
