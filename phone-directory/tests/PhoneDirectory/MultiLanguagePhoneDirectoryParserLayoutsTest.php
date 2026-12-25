<?php

namespace Tests\PhoneDirectory;

/** Street-first, phone-only and single-line layouts. */
class MultiLanguagePhoneDirectoryParserLayoutsTest extends MultiLanguagePhoneDirectoryParserCase
{
    public function testStreetFirstLayoutIsNotReadAsTheName(): void
    {
        $entity = $this->onlyEntry("Calle Mayor 12\nJuan García López\n555-123-4567", 'es')['entity'];

        $this->assertEquals('García López, Juan', $entity->getFormattedName());
        $this->assertEquals('Calle Mayor 12', $entity->getStreet());
    }

    public function testPhoneOnlyLineIsNotAlsoReadAsStreet(): void
    {
        $entity = $this->onlyEntry("JONES, Ann\n555 234 5678\n45 Pine Street", 'en')['entity'];

        $this->assertEquals('45 Pine Street', $entity->getStreet());
        $this->assertEquals('555 234 5678', $entity->getPhoneNumber());
    }

    public function testSingleLineEntryCommaDelimited(): void
    {
        $entity = $this->onlyEntry('García, Juan, Calle Mayor 12, 555-123-4567', 'es')['entity'];

        $this->assertEquals('García, Juan', $entity->getFormattedName());
        $this->assertEquals('Calle Mayor 12', $entity->getStreet());
        $this->assertEquals('555-123-4567', $entity->getPhoneNumber());
    }

    public function testSingleLineEntryWithTwoSpanishSurnamesAndNoDelimiter(): void
    {
        $entity = $this->onlyEntry('GARCIA LOPEZ Juan 12 Calle Mayor 555-123-4567', 'es')['entity'];

        $this->assertEquals(['Garcia', 'Lopez'], $entity->getLastNames());
        $this->assertEquals('Juan', $entity->getFirstName());
        $this->assertEquals('12 Calle Mayor', $entity->getStreet());
    }

    public function testGermanCompoundStreetInSingleLineEntry(): void
    {
        $entity = $this->onlyEntry('Hans Müller, Hauptstraße 5, 555-111-2222', 'de')['entity'];

        $this->assertEquals('Hauptstraße 5', $entity->getStreet());
    }
}
