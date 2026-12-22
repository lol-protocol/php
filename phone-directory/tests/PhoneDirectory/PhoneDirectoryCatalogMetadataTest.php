<?php

namespace Tests\PhoneDirectory;

/** Directory metadata and the year of a directory. */
class PhoneDirectoryCatalogMetadataTest extends PhoneDirectoryCatalogCase
{
    public function testDirectoriesByCountryAndYear(): void
    {
        $usDirectories = $this->catalog->getByCountry('US');
        $this->assertNotEmpty($usDirectories);

        $us1950 = $this->catalog->getByYear(1950);
        $this->assertNotEmpty($us1950);
    }

    public function testDirectoryMetadata(): void
    {
        $all = $this->catalog->getAll();

        foreach ($all as $dir) {
            $this->assertNotEmpty($dir['title']);
            $this->assertNotEmpty($dir['country']);
            $this->assertGreaterThan(0, $dir['estimatedPages']);
            $this->assertGreaterThan(0, $dir['estimatedEntries']);
            $this->assertNotEmpty($dir['format']);
        }
    }

    public function testEstimatedDataRealistic(): void
    {
        $all = $this->catalog->getAll();

        foreach ($all as $dir) {
            $entriesPerPage = $dir['estimatedEntries'] / $dir['estimatedPages'];

            $this->assertGreaterThan(1, $entriesPerPage);
            $this->assertLessThan(1000, $entriesPerPage);
        }
    }

    public function testMultipleCountriesRepresented(): void
    {
        $countries = $this->catalog->getCountriesList();

        $expectedCountries = ['US', 'GB', 'FR', 'DE', 'ES'];
        foreach ($expectedCountries as $country) {
            $this->assertContains($country, $countries);
        }
    }

    public function testYearOfDirectoryComesFromTheCatalogOrFromTheId(): void
    {
        $this->assertSame(1930, $this->catalog->yearOfDirectory('es_1930_madrid'));
        $this->assertSame(1990, $this->catalog->yearOfDirectory('custom_1990_springfield'));
        $this->assertNull($this->catalog->yearOfDirectory('edicion19300'), 'five digits in a row are not a year');
        $this->assertNull($this->catalog->yearOfDirectory('sin_anio'));
        $this->assertNull($this->catalog->yearOfDirectory(''));
        $this->assertNull($this->catalog->yearOfDirectory(null));
    }

    /** A later year can only make a directory look more recent, which hides it: the safe side for Privacy. */
    public function testYearOfDirectoryWithTwoYearsInTheIdTakesTheLatest(): void
    {
        $this->assertSame(1985, $this->catalog->yearOfDirectory('scan_1925_reimpresion_1985'));
        $this->assertSame(1985, $this->catalog->yearOfDirectory('madrid_1985_de_la_edicion_1925'));
        $this->assertSame(2024, $this->catalog->yearOfDirectory('guia_2024_copia_de_1930'));
    }

    public function testYearRangeSpansCenturies(): void
    {
        $stats = $this->catalog->getStatistics();

        $this->assertGreaterThanOrEqual(1870, $stats['yearsSpan']['earliest']);
        $this->assertLessThanOrEqual(2024, $stats['yearsSpan']['latest']);
    }
}
