<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\GeoLocation;

/** Creating a location and validating the country code. */
class GeoLocationCreationTest extends TestCase
{
    public function testCreateBasicLocation(): void
    {
        $location = new GeoLocation('US', '123 Main Street');

        $this->assertEquals('US', $location->getCountryCode());
        $this->assertEquals('123 Main Street', $location->getStreet());
        $this->assertNull($location->getCity());
        $this->assertNull($location->getZone());
    }

    public function testCreateCompleteLocation(): void
    {
        $location = new GeoLocation(
            'US',
            '123 Main Street',
            'New York',
            'New York'
        );

        $this->assertEquals('US', $location->getCountryCode());
        $this->assertEquals('123 Main Street', $location->getStreet());
        $this->assertEquals('New York', $location->getZone());
        $this->assertEquals('New York', $location->getCity());
    }

    public function testCountryCodeUppercase(): void
    {
        $location1 = new GeoLocation('us', '123 Main Street');
        $location2 = new GeoLocation('US', '123 Main Street');

        $this->assertEquals('US', $location1->getCountryCode());
        $this->assertEquals('US', $location2->getCountryCode());
    }

    public function testInvalidCountryCodeLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new GeoLocation('USA', '123 Main Street');
    }

    public function testInvalidCountryCodeTooShort(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new GeoLocation('U', '123 Main Street');
    }

    public function testInvalidCountryCodeNonAlphabetic(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new GeoLocation('12', '123 Main Street');
    }

    /** `$` en una expresión regular de PHP deja pasar un salto de línea final: el código se guardaba como "CL\n". */
    public function testCountryCodeWithTrailingNewlineIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new GeoLocation("CL\n", '123 Main Street');
    }
}
