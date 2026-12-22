<?php

namespace Tests\PhoneDirectory;

/** Statistics and the lists of countries and years. */
class PhoneDirectoryCatalogStatisticsTest extends PhoneDirectoryCatalogCase
{
    public function testGetStatistics(): void
    {
        $stats = $this->catalog->getStatistics();

        $this->assertArrayHasKey('totalDirectories', $stats);
        $this->assertArrayHasKey('totalCountries', $stats);
        $this->assertArrayHasKey('totalYears', $stats);
        $this->assertArrayHasKey('totalPages', $stats);
        $this->assertArrayHasKey('totalEntries', $stats);

        $this->assertGreaterThan(0, $stats['totalDirectories']);
        $this->assertGreaterThan(0, $stats['totalCountries']);
        $this->assertGreaterThan(0, $stats['totalPages']);
        $this->assertGreaterThan(0, $stats['totalEntries']);
    }

    public function testStatisticsConsistency(): void
    {
        $stats = $this->catalog->getStatistics();

        $this->assertEquals(
            $stats['totalDirectories'],
            count($this->catalog->getAll())
        );

        // Verify totalPages is greater than averagePagesPerDirectory
        $this->assertGreaterThan(
            $stats['averagePagesPerDirectory'],
            $stats['totalPages']
        );
    }

    public function testGetCountriesList(): void
    {
        $countries = $this->catalog->getCountriesList();

        $this->assertNotEmpty($countries);
        $this->assertIsArray($countries);

        foreach ($countries as $country) {
            $this->assertEquals(2, strlen($country));
        }
    }

    public function testCountriesListSorted(): void
    {
        $countries = $this->catalog->getCountriesList();
        $sortedCountries = $countries;
        sort($sortedCountries);

        $this->assertEquals($sortedCountries, $countries);
    }

    public function testGetYearsList(): void
    {
        $years = $this->catalog->getYearsList();

        $this->assertNotEmpty($years);
        $this->assertIsArray($years);

        foreach ($years as $year) {
            $this->assertIsInt($year);
            $this->assertGreaterThanOrEqual(1870, $year);
            $this->assertLessThanOrEqual(2024, $year);
        }
    }

    public function testYearsListSorted(): void
    {
        $years = $this->catalog->getYearsList();
        $sortedYears = $years;
        sort($sortedYears);

        $this->assertEquals($sortedYears, $years);
    }
}
