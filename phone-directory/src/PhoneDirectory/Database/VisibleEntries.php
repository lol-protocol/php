<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Reading entries as the reader may see them (Privacy), for PhoneDirectoryPDODatabase.
 *
 * @phpstan-import-type Row from EntityPDODatabase
 * @phpstan-import-type SqlParams from EntityPDODatabase
 */
trait VisibleEntries
{
    /**
     * Whether another entry that may be alive has the same phone number or address as this one: a relative,
     * whose contact details a recorded death must not show. Only asked of an entry that is shown because
     * of its death mark (Privacy::showsOnlyBecauseOfDeath()).
     */
    private function sharesWithSomeoneAlive(int $id): bool
    {
        $params = [':self' => $id];
        $stmt = $this->connection()->prepare('SELECT 1 FROM phone_directory WHERE id = :self AND ' . $this->livingRelativeExists($params) . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * SQL that says whether a row other than the outer one (phone_directory) may be alive and shares its phone
     * number or street, also when the street is written with other capitals, accents or abbreviations ("C/ MAYOR 12"). "May be alive" is conservative: anything not recorded as dead and not in a directory
     * old enough to show.
     *
     * @param SqlParams $params
     */
    private function livingRelativeExists(array &$params): string
    {
        $old = self::placeholders('old', $this->privacy->shownCatalogDirectories(), $params);
        $notOld = $old === '' ? '' : " AND (relative.source_directory_id IS NULL OR relative.source_directory_id NOT IN ({$old}))";

        return 'EXISTS (SELECT 1 FROM phone_directory relative WHERE relative.id <> phone_directory.id AND relative.deceased_year IS NULL' . $notOld
            . ' AND ((phone_directory.phone_number IS NOT NULL AND relative.phone_number = phone_directory.phone_number)'
            . ' OR relative.street_folded = phone_directory.street_folded'
            . " OR (phone_directory.street_key <> '' AND relative.street_key = phone_directory.street_key)))";
    }

    /**
     * Adds $values to $params as :name0, :name1... and gives that list for an IN (...); '' when there are none.
     *
     * @param list<string> $values
     * @param SqlParams $params
     */
    private static function placeholders(string $name, array $values, array &$params): string
    {
        $placeholders = [];
        foreach ($values as $i => $value) {
            $placeholders[] = ":{$name}{$i}";
            $params[":{$name}{$i}"] = $value;
        }

        return implode(', ', $placeholders);
    }

    /**
     * The entries matching $where that this reader may see. For a visitor, the rows that cannot be shown
     * whatever their content (a catalog directory that is too recent, or no directory at all, and no death
     * recorded; or a death that is too recent) are left out in SQL; Privacy::filter() then decides the rest, such as an id outside the catalog.
     * With $limit it is one page of that, counted over what the reader may see.
     *
     * @param SqlParams $params
     * @return list<PhoneDirectoryEntry>
     */
    protected function queryShown(string $where, array $params, string $orderBy, ?int $limit = null, int $offset = 0): array
    {
        if ($this->privacy->hidesLiving()) {
            $hidden = self::placeholders('hidden', $this->privacy->hiddenCatalogDirectories(), $params);
            $notHidden = $hidden === '' ? '' : " AND source_directory_id NOT IN ({$hidden})";
            $living = $this->livingRelativeExists($params);
            $params[':shownDeath'] = $this->privacy->latestShownDeathYear();
            $where = "({$where}) AND (deceased_year IS NULL OR deceased_year <= :shownDeath)"
                . " AND ((deceased_year IS NOT NULL AND NOT {$living}) OR (source_directory_id IS NOT NULL{$notHidden}))";
        }

        return $this->fetchPage($where, $params, $orderBy, $limit, $offset, $this->privacy->hidesLiving(), fn(array $rows) => $this->shown($rows));
    }

    /**
     * The rows as entries, without the ones this reader may not see.
     *
     * @param array<Row> $rows
     * @return list<PhoneDirectoryEntry>
     */
    private function shown(array $rows): array
    {
        $shown = [];
        foreach ($this->privacy->filter(array_map([$this, 'rowToEntity'], $rows)) as $entry) {
            // The SQL already left out the recorded deaths that share a phone or address with someone who may be
            // alive; this catches the ones it could not tell apart (an id outside the catalog).
            if (!$this->privacy->showsOnlyBecauseOfDeath($entry) || !$this->sharesWithSomeoneAlive($entry->getId())) {
                $shown[] = $entry;
            }
        }

        return $shown;
    }
}
