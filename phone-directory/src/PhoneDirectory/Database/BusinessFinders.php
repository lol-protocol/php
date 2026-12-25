<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Entity\JuridicalEntity;

/**
 * Las búsquedas de empresas en JuridicalEntityPDODatabase: por nombre, tipo y criterios (por calle y todas: SharedFinders).
 * Todas devuelven solo lo que quien lee puede ver (queryShown).
 */
trait BusinessFinders
{
    /** @return list<JuridicalEntity> */
    public function findByBusinessName(string $name, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('business_name_folded', $name, 'business_name', $limit, $offset);
    }

    /** @return list<JuridicalEntity> */
    public function findByBusinessType(string $type, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('business_type', $type, 'business_name', $limit, $offset, false);
    }

    /**
     * @param array{businessName?: string, street?: string, phone?: string, businessType?: string} $criteria
     * @return list<JuridicalEntity>
     */
    public function search(array $criteria, ?int $limit = null, int $offset = 0): array
    {
        return $this->searchShown($criteria, [
            'businessName' => ['column' => 'business_name_folded', 'contains' => true, 'fold' => true],
            'street' => ['column' => 'street_folded', 'contains' => true, 'fold' => true],
            'phone' => ['column' => 'phone_number'],
            'businessType' => ['column' => 'business_type', 'contains' => true],
        ], 'business_name', $limit, $offset);
    }
}
