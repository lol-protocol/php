<?php

namespace PhoneDirectory;

/**
 * Lo que el catálogo cuenta de sí mismo: sus estadísticas y las listas de países y años. Lo usa PhoneDirectoryCatalog,
 * que aporta `$directories`.
 *
 * @phpstan-import-type Directory from PhoneDirectoryCatalog
 */
trait CatalogSummary
{
    /**
     * @return array{
     *     totalDirectories: int,
     *     totalCountries: int,
     *     totalYears: int,
     *     yearsSpan: array{earliest: int, latest: int},
     *     totalPages: int,
     *     totalEntries: int,
     *     averagePagesPerDirectory: int,
     *     averageEntriesPerDirectory: int
     * }
     */
    public function getStatistics(): array
    {
        $totalPages = array_sum(array_column($this->directories, 'estimatedPages'));
        $totalEntries = array_sum(array_column($this->directories, 'estimatedEntries'));
        $countries = $this->getCountriesList();
        $years = $this->getYearsList();

        return [
            'totalDirectories' => count($this->directories),
            'totalCountries' => count($countries),
            'totalYears' => count($years),
            'yearsSpan' => [
                'earliest' => $years === [] ? 0 : min($years),
                'latest' => $years === [] ? 0 : max($years),
            ],
            'totalPages' => $totalPages,
            'totalEntries' => $totalEntries,
            'averagePagesPerDirectory' => (int) ($totalPages / count($this->directories)),
            'averageEntriesPerDirectory' => (int) ($totalEntries / count($this->directories)),
        ];
    }

    /** @return list<string> */
    public function getCountriesList(): array
    {
        $countries = array_unique(array_column($this->directories, 'country'));
        sort($countries);
        return $countries;
    }

    /** @return list<int> */
    public function getYearsList(): array
    {
        $years = array_unique(array_column($this->directories, 'year'));
        sort($years);
        return $years;
    }
}
