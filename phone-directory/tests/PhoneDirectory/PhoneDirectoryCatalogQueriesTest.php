<?php

namespace Tests\PhoneDirectory;

/** Listing directories by country and year. */
class PhoneDirectoryCatalogQueriesTest extends PhoneDirectoryCatalogCase
{
    public function testCatalogHasDirectories(): void
    {
        $all = $this->catalog->getAll();

        $this->assertNotEmpty($all);
        $this->assertGreaterThan(10, count($all));
    }

    public function testGetAllReturnsArray(): void
    {
        $all = $this->catalog->getAll();

        $this->assertIsArray($all);
        foreach ($all as $dir) {
            $this->assertArrayHasKey('title', $dir);
            $this->assertArrayHasKey('year', $dir);
            $this->assertArrayHasKey('country', $dir);
            $this->assertArrayHasKey('estimatedEntries', $dir);
        }
    }

    public function testGetByCountry(): void
    {
        $usDirectories = $this->catalog->getByCountry('US');

        $this->assertNotEmpty($usDirectories);
        foreach ($usDirectories as $dir) {
            $this->assertEquals('US', $dir['country']);
        }
    }

    public function testGetByCountryCaseInsensitive(): void
    {
        $us1 = $this->catalog->getByCountry('US');
        $us2 = $this->catalog->getByCountry('us');

        $this->assertEquals(count($us1), count($us2));
    }

    public function testGetByYear(): void
    {
        $y1950 = $this->catalog->getByYear(1950);

        $this->assertNotEmpty($y1950);
        foreach ($y1950 as $dir) {
            $this->assertEquals(1950, $dir['year']);
        }
    }

    public function testGetByYearRange(): void
    {
        $range = $this->catalog->getByYearRange(1900, 1950);

        $this->assertNotEmpty($range);
        $this->assertArrayHasKey('es_1930_madrid', $this->catalog->getByYearRange(1930, 1930), 'both ends count');
        foreach ($range as $dir) {
            $this->assertGreaterThanOrEqual(1900, $dir['year']);
            $this->assertLessThanOrEqual(1950, $dir['year']);
        }
    }
}
