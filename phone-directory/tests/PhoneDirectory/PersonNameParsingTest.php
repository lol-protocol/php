<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PersonName;

/** Parsing names with and without particles and middle names. */
class PersonNameParsingTest extends TestCase
{
    public function testParseSimpleName(): void
    {
        $name = new PersonName('John Smith');

        $this->assertEquals('John', $name->getFirstName());
        $this->assertEquals(['Smith'], $name->getLastNames());
        $this->assertEquals('John Smith', $name->getFullName());
    }

    public function testParseThreePartName(): void
    {
        $name = new PersonName('John Michael Smith');

        $this->assertEquals('John', $name->getFirstName());
        $this->assertEquals(['Michael'], $name->getMiddleNames());
        $this->assertEquals(['Smith'], $name->getLastNames());
    }

    public function testParseCompoundLastName(): void
    {
        $name = new PersonName('Juan Carlos García López', 'es');

        $this->assertEquals('Juan', $name->getFirstName());
        $this->assertEquals(['García', 'López'], $name->getLastNames());
    }

    public function testParseSpanishParticle(): void
    {
        $name = new PersonName('María de la Cruz');

        $this->assertEquals('María', $name->getFirstName());
        $this->assertContains('de', $name->getLastNames());
        $this->assertContains('la', $name->getLastNames());
        $this->assertContains('Cruz', $name->getLastNames());
    }

    public function testParseItalianParticle(): void
    {
        $name = new PersonName('Giancarlo di Rossi');

        $this->assertEquals('Giancarlo', $name->getFirstName());
        $this->assertContains('di', $name->getLastNames());
        $this->assertContains('Rossi', $name->getLastNames());
    }

    public function testParseGermanParticle(): void
    {
        $name = new PersonName('Hans von Neumann');

        $this->assertEquals('Hans', $name->getFirstName());
        $this->assertContains('von', $name->getLastNames());
        $this->assertContains('Neumann', $name->getLastNames());
    }

    public function testParseFormattedName(): void
    {
        $name = new PersonName('John Michael Smith');

        $this->assertEquals('Smith, John Michael', $name->getFormattedName());
    }

    public function testParseMultipleMiddleNames(): void
    {
        $name = new PersonName('Robert Henry Thomas Brown');

        $this->assertEquals('Robert', $name->getFirstName());
        $this->assertEquals(['Henry', 'Thomas'], $name->getMiddleNames());
        $this->assertEquals(['Brown'], $name->getLastNames());
    }
}
