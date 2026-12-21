<?php

namespace PhoneDirectory;

/**
 * @phpstan-type Directory array{
 *     title: string,
 *     year: int,
 *     country: string,
 *     zone: string,
 *     city: string,
 *     estimatedPages: int,
 *     estimatedEntries: int,
 *     archiveUrl: string,
 *     format: string
 * }
 */
class PhoneDirectoryCatalog
{
    /** The directories themselves, as data: see the file's own comment. */
    private const DATA_FILE = __DIR__ . '/../../data/directorios.php';

    /** @var array<string, Directory> */
    private array $directories = [];

    public function __construct()
    {
        $this->loadHistoricalDirectories();
    }

    private function loadHistoricalDirectories(): void
    {
        $this->directories = require self::DATA_FILE;
    }

    /** @return array<string, Directory> */
    public function getAll(): array
    {
        return $this->directories;
    }

    /** @return Directory|null */
    public function get(string $directoryId): ?array
    {
        return $this->directories[$directoryId] ?? null;
    }

    /**
     * The year a directory was published: the catalog's, or the one a directory id outside the
     * catalog embeds, following the catalog's own "<country>_<year>_<place>" convention (e.g.
     * "custom_1990_springfield"). Null when neither says.
     *
     * Not \b: an underscore is a "word" character too, so "custom_1990_x" has no word boundary
     * around the digits at all; look for a 4-digit run not itself touching other digits instead.
     *
     * With more than one year in the id ("scan_1925_reprint_1985") the latest wins: a later year can only
     * make the directory look more recent, so it is hidden from a visitor rather than shown by mistake.
     */
    public function yearOfDirectory(?string $directoryId): ?int
    {
        if ($directoryId === null || $directoryId === '') {
            return null;
        }

        $catalogYear = $this->get($directoryId)['year'] ?? null;
        if ($catalogYear !== null) {
            return $catalogYear;
        }

        preg_match_all('/(?<!\d)(1[89]\d{2}|20\d{2})(?!\d)/', $directoryId, $m);
        $years = array_map('intval', $m[1]);
        if ($years !== []) {
            return max($years);
        }

        return null;
    }

    /** @return array<string, Directory> */
    public function getByCountry(string $countryCode): array
    {
        return array_filter(
            $this->directories,
            fn($dir) => $dir['country'] === strtoupper($countryCode)
        );
    }

    /** @return array<string, Directory> */
    public function getByYear(int $year): array
    {
        return array_filter(
            $this->directories,
            fn($dir) => $dir['year'] === $year
        );
    }

    /** @return array<string, Directory> */
    public function getByYearRange(int $startYear, int $endYear): array
    {
        return array_filter(
            $this->directories,
            fn($dir) => $dir['year'] >= $startYear && $dir['year'] <= $endYear
        );
    }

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
        $countries = array_unique(array_column($this->directories, 'country'));
        $years = array_unique(array_column($this->directories, 'year'));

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
