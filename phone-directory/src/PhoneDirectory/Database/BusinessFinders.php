<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Entity\JuridicalEntity;

/**
 * Las búsquedas de empresas en JuridicalEntityPDODatabase: por nombre, calle, teléfono, tipo, todas y por criterios.
 * Todas devuelven solo lo que quien lee puede ver (queryShown).
 *
 * @phpstan-import-type Row from EntityPDODatabase
 */
trait BusinessFinders
{
    /** @return list<JuridicalEntity> */
    public function findByBusinessName(string $name, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('business_name_folded', $name, 'business_name', $limit, $offset);
    }

    /** @return list<JuridicalEntity> */
    public function findByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('street_folded', $street, 'street, business_name', $limit, $offset);
    }

    public function findByPhone(string $phone): ?JuridicalEntity
    {
        if (!$this->privacy->hidesLiving()) {
            $row = $this->findOneByPhone($phone);
            return $row ? $this->rowToEntity($row) : null;
        }

        // A number is reused from one edition to the next: the first row may be hidden and a later one shown.
        $stmt = $this->connection()->prepare('SELECT * FROM juridical_entities WHERE phone_number = :phone ORDER BY id');
        $stmt->execute([':phone' => $phone]);

        return $this->shown($stmt->fetchAll(\PDO::FETCH_ASSOC))[0] ?? null;
    }

    /** @return list<JuridicalEntity> */
    public function findByBusinessType(string $type, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('business_type', $type, 'business_name', $limit, $offset, false);
    }

    /** @return list<JuridicalEntity> */
    public function getAll(?int $limit = null, int $offset = 0): array
    {
        return $this->queryShown('1 = 1', [], 'business_name', $limit, $offset);
    }

    /**
     * @param array{businessName?: string, street?: string, phone?: string, businessType?: string} $criteria
     * @return list<JuridicalEntity>
     */
    public function search(array $criteria, ?int $limit = null, int $offset = 0): array
    {
        [$where, $params] = $this->buildSearchWhere($criteria, [
            'businessName' => ['column' => 'business_name_folded', 'contains' => true, 'fold' => true],
            'street' => ['column' => 'street_folded', 'contains' => true, 'fold' => true],
            'phone' => ['column' => 'phone_number'],
            'businessType' => ['column' => 'business_type', 'contains' => true],
        ]);

        if (empty($where)) {
            return $this->getAll($limit, $offset);
        }

        return $this->queryShown(implode(' AND ', $where), $params, 'business_name', $limit, $offset);
    }
}
