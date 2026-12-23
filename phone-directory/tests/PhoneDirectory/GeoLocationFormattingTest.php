<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\GeoLocation;

/** Full address, array form and special characters. */
class GeoLocationFormattingTest extends TestCase
{
    public function testGetFullAddress(): void
    {
        $location = new GeoLocation(
            'ES',
            'Calle Principal 456',
            'Madrid',
            'Madrid'
        );

        $address = $location->getFullAddress();
        $this->assertStringContainsString('Calle Principal 456', $address);
        $this->assertStringContainsString('Madrid', $address);
        $this->assertStringContainsString('ES', $address);
    }

    public function testGetFullAddressWithoutCity(): void
    {
        $location = new GeoLocation(
            'FR',
            '123 Rue de Rivoli',
            'Île-de-France'
        );

        $address = $location->getFullAddress();
        $this->assertStringContainsString('123 Rue de Rivoli', $address);
        $this->assertStringContainsString('Île-de-France', $address);
        $this->assertStringContainsString('FR', $address);
    }

    public function testGetFullAddressOnlyStreetAndCountry(): void
    {
        $location = new GeoLocation('DE', 'Hauptstraße 789');

        $address = $location->getFullAddress();
        $this->assertEquals('Hauptstraße 789, DE', $address);
    }

    public function testToArray(): void
    {
        $location = new GeoLocation(
            'IT',
            'Via Roma 100',
            'Lazio',
            'Rome'
        );

        $array = $location->toArray();

        $this->assertEquals('IT', $array['countryCode']);
        $this->assertEquals('Via Roma 100', $array['street']);
        $this->assertEquals('Lazio', $array['zone']);
        $this->assertEquals('Rome', $array['city']);
        $this->assertArrayHasKey('fullAddress', $array);
    }

    public function testMultipleCountryCodes(): void
    {
        $countries = ['US', 'GB', 'FR', 'DE', 'ES', 'IT', 'MX', 'AR', 'CA', 'AU'];

        foreach ($countries as $country) {
            $location = new GeoLocation($country, 'Test Street');
            $this->assertEquals($country, $location->getCountryCode());
        }
    }

    public function testSpecialCharactersInStreet(): void
    {
        $street = "123 Rue d'Arcole";
        $location = new GeoLocation('FR', $street);

        $this->assertEquals($street, $location->getStreet());
    }

    public function testSpecialCharactersInCity(): void
    {
        $city = "São Paulo";
        $location = new GeoLocation('BR', '123 Main St', null, $city);

        $this->assertEquals($city, $location->getCity());
    }

    /** "0" es un valor, no un vacío (empty("0") es true en PHP). */
    public function testAZoneCalledZeroIsPartOfTheAddress(): void
    {
        $this->assertSame('Calle 1, 0, ES', (new GeoLocation('ES', 'Calle 1', '0', ''))->getFullAddress());
    }
}
