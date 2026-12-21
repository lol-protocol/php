<?php

namespace PhoneDirectory\Database;

use PhoneDirectory\DatabaseConstants;

/**
 * The WHERE clause of a search by criteria, for EntityPDODatabase.
 */
trait SearchCriteria
{
    /**
     * Build a parameterized WHERE clause from search criteria, skipping empty ones.
     *
     * $fieldMap maps a criteria key to ['column' => string, 'contains' => bool, 'fold' => bool].
     * 'contains' uses the dialect's substring match instead of equality; 'fold' applies accent/case
     * folding to the value before comparing it against a *_folded column.
     *
     * A key that is not in $fieldMap throws. It used to be ignored, so a typo (['nmae' => 'García']), or
     * the person database's 'name' sent to the juridical one (which calls it 'businessName'), matched
     * nothing and search() quietly returned every row. A value of '' (or null) means "no criterion" and
     * is skipped; '0' is a value like any other.
     *
     * @param array<string, string> $criteria
     * @param array<string, array{column: string, contains?: bool, fold?: bool}> $fieldMap
     * @return array{0: string[], 1: array<string, mixed>} [$whereClauses, $params]
     * @throws \InvalidArgumentException If $criteria has a key that is not in $fieldMap
     */
    protected function buildSearchWhere(array $criteria, array $fieldMap): array
    {
        $unknown = array_diff(array_keys($criteria), array_keys($fieldMap));
        if ($unknown !== []) {
            throw new \InvalidArgumentException(sprintf(
                DatabaseConstants::ERROR_UNKNOWN_SEARCH_CRITERIA,
                implode(', ', $unknown),
                implode(', ', array_keys($fieldMap))
            ));
        }

        $where = [];
        $params = [];

        foreach ($fieldMap as $criteriaKey => $spec) {
            $criterion = $criteria[$criteriaKey] ?? '';
            if ($criterion === '') {
                continue;
            }

            $placeholder = ':' . $criteriaKey;
            $value = ($spec['fold'] ?? false) ? $this->fold($criterion) : $criterion;

            if ($spec['contains'] ?? false) {
                $where[] = $this->dialect()->containsCondition($spec['column'], $placeholder);
                $params[$placeholder] = $this->dialect()->containsValue($value);
            } else {
                $where[] = $spec['column'] . ' = ' . $placeholder;
                $params[$placeholder] = $value;
            }
        }

        return [$where, $params];
    }
}
