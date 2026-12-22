<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PersonName;

/** Case, spaces, zero and the array form. */
class PersonNameNormalizationTest extends TestCase
{
    public function testMiddleInitialIsNotConnectorWithoutLanguage(): void
    {
        $name = new PersonName('JOHN E SMITH');

        $this->assertEquals(['John', 'E'], $name->getFirstNames());
        $this->assertEquals(['Smith'], $name->getLastNames());
    }

    public function testUppercaseAccentedNamesAreNormalized(): void
    {
        $name = new PersonName('GARCÍA LÓPEZ, JOSÉ ÁNGEL');

        $this->assertEquals('García López, José Ángel', $name->getFormattedName());
    }

    public function testUppercaseParticlesAreLowercasedInSurname(): void
    {
        $name = new PersonName('DE LA CRUZ, MARÍA');

        $this->assertEquals('de la Cruz, María', $name->getFormattedName());
    }

    public function testSingleWordNameIsNormalized(): void
    {
        $name = new PersonName('MADONNA');

        $this->assertEquals('Madonna', $name->getFullName());
    }

    public function testToArray(): void
    {
        $name = new PersonName('John David Smith');
        $array = $name->toArray();

        $this->assertArrayHasKey('fullName', $array);
        $this->assertArrayHasKey('firstName', $array);
        $this->assertArrayHasKey('firstNames', $array);
        $this->assertArrayHasKey('middleNames', $array);
        $this->assertArrayHasKey('lastNames', $array);
        $this->assertArrayHasKey('primaryLastName', $array);
        $this->assertArrayHasKey('formattedName', $array);
    }

    public function testSingleWordName(): void
    {
        $name = new PersonName('Madonna');

        $this->assertEquals('Madonna', $name->getFirstName());
        $this->assertEmpty($name->getLastNames());
    }

    public function testCaseSensitivity(): void
    {
        $name1 = new PersonName('JOHN SMITH');
        $name2 = new PersonName('john smith');
        $name3 = new PersonName('John Smith');

        $this->assertEquals($name1->getFullName(), $name2->getFullName());
        $this->assertEquals($name2->getFullName(), $name3->getFullName());
    }

    public function testMultipleSpaces(): void
    {
        $name = new PersonName('John    Michael    Smith');

        $this->assertEquals('John Michael Smith', $name->getFullName());
    }

    /** empty("0") is true in PHP: a value of "0" must not be reported as empty (only a blank one is). */
    public function testAZeroIsNotAnEmptyValue(): void
    {
        $this->assertSame('0', (new \PhoneDirectory\Entity\PersonName('0'))->getFullName());
        $this->assertSame('0', (new \PhoneDirectory\Entity\PhoneDirectoryEntry(fullName: 'Ana', countryCode: 'ES', street: '0'))->getStreet());
        $this->expectException(\InvalidArgumentException::class);
        new \PhoneDirectory\Entity\PhoneDirectoryEntry(fullName: 'Ana', countryCode: 'ES', street: '  ');
    }
}
