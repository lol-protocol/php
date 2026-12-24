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
        return !$this->mayBeAlive($entry) && !$this->diedRecently($entry);
    }

    /**
     * The entries that may be shown, in their order.
     *
     * @param iterable<PhoneDirectoryEntry> $entries
     * @return list<PhoneDirectoryEntry>
     */
    public function filter(iterable $entries): array
    {
        return self::keep($entries, $this->allows(...));
    }

    /**
     * The businesses that may be shown, in their order.
     *
     * @param iterable<JuridicalEntity> $businesses
     * @return list<JuridicalEntity>
     */
    public function filterBusinesses(iterable $businesses): array
    {
        return self::keep($businesses, fn(JuridicalEntity $business) => !$this->mayNameALivingPerson($business));
    }

    /**
     * @template T
     * @param iterable<T> $items
     * @param callable(T): bool $mayShow
     * @return list<T>
     */
    private static function keep(iterable $items, callable $mayShow): array
    {
        $kept = [];
        foreach ($items as $item) {
            if ($mayShow($item)) {
                $kept[] = $item;
            }
        }

        return $kept;
    }
}
