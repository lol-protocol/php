<?php

namespace PhoneDirectory;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Filtrar lo que quien lee puede ver: una entrada, una lista de entradas o una lista de empresas, para Privacy.
 */
trait PrivacyFilters
{
    public function allows(PhoneDirectoryEntry $entry): bool
    {
        return !$this->mayBeAlive($entry);
    }

    /**
     * The entries that may be shown, in their order.
     *
     * @param iterable<PhoneDirectoryEntry> $entries
     * @return list<PhoneDirectoryEntry>
     */
    public function filter(iterable $entries): array
    {
        $shown = [];
        foreach ($entries as $entry) {
            if ($this->allows($entry)) {
                $shown[] = $entry;
            }
        }

        return $shown;
    }

    /**
     * The businesses that may be shown, in their order.
     *
     * @param iterable<JuridicalEntity> $businesses
     * @return list<JuridicalEntity>
     */
    public function filterBusinesses(iterable $businesses): array
    {
        $shown = [];
        foreach ($businesses as $business) {
            if (!$this->mayNameALivingPerson($business)) {
                $shown[] = $business;
            }
        }

        return $shown;
    }
}
