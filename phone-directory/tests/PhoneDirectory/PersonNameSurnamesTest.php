<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PersonName;

/** Surnames per language: Spanish, Portuguese and German particles and connectors. */
class PersonNameSurnamesTest extends TestCase
{
    public function testSpanishThreePartNameHasTwoSurnames(): void
    {
        $name = new PersonName('Juan García López', 'es');

        $this->assertEquals(['Juan'], $name->getFirstNames());
        $this->assertEquals(['García', 'López'], $name->getLastNames());
    }

    public function testSpanishTwoPartNameKeepsGivenName(): void
    {
        $name = new PersonName('Juan García', 'es');

        $this->assertEquals(['Juan'], $name->getFirstNames());
        $this->assertEquals(['García'], $name->getLastNames());
    }

    public function testSpanishParticleInGivenNameIsNotSurname(): void
    {
        $name = new PersonName('María del Carmen García López', 'es');

        $this->assertEquals(['María', 'del', 'Carmen'], $name->getFirstNames());
        $this->assertEquals(['García', 'López'], $name->getLastNames());
    }

    public function testSpanishConnectorJoinsSurnames(): void
    {
        $name = new PersonName('José Ortega y Gasset', 'es');

        $this->assertEquals(['José'], $name->getFirstNames());
        $this->assertEquals(['Ortega', 'y', 'Gasset'], $name->getLastNames());
    }

    public function testPortugueseParticlesAndConnector(): void
    {
        $name = new PersonName('João da Silva e Souza', 'pt');

        $this->assertEquals(['João'], $name->getFirstNames());
        $this->assertEquals(['da', 'Silva', 'e', 'Souza'], $name->getLastNames());
    }

    public function testChainedGermanParticles(): void
    {
        $name = new PersonName('Ludwig Mies van der Rohe', 'de');

        $this->assertEquals(['Ludwig', 'Mies'], $name->getFirstNames());
        $this->assertEquals(['van', 'der', 'Rohe'], $name->getLastNames());
    }

    public function testGetPrimaryLastName(): void
    {
        $name = new PersonName('García López, Juan');

        $this->assertEquals('García', $name->getPrimaryLastName());
    }
}
