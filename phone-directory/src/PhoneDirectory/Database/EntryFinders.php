<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\SurnameKeys;

/**
 * Las búsquedas de personas en PhoneDirectoryPDODatabase: por nombre, calle, teléfono, sonido del apellido, directorio
 * de origen, todas y por criterios. Todas devuelven solo lo que quien lee puede ver (queryShown).
 */
trait EntryFinders
{
    /** @return list<PhoneDirectoryEntry> */
    public function findByName(string $name, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('full_name_folded', $name, 'full_name', $limit, $offset);
    }

    /** @return list<PhoneDirectoryEntry> */
    public function findByStreet(string $street, ?int $limit = null, int $offset = 0): array
    {
        return $this->queryContaining('street_folded', $street, 'street, full_name', $limit, $offset);
    }

    /** @return list<PhoneDirectoryEntry> */
    public function findBySurnameSound(string $surname, ?string $language = null, ?int $limit = null, int $offset = 0): array
    {
        // PersonName guarda el idioma en minúsculas.
        $language = $language === null ? null : strtolower($language);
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
     * @param array{name?: string, street?: string, phone?: string} $criteria
     * @return list<PhoneDirectoryEntry>
     */
    public function search(array $criteria, ?int $limit = null, int $offset = 0): array
    {
        return $this->searchShown($criteria, [
            'name' => ['column' => 'full_name_folded', 'contains' => true, 'fold' => true],
            'street' => ['column' => 'street_folded', 'contains' => true, 'fold' => true],
            'phone' => ['column' => 'phone_number'],
        ], 'full_name', $limit, $offset);
    }
}
