<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;

/** Businesses: type, country, source and the languages that have them. */
class MultiLanguagePhoneDirectoryParserBusinessTest extends MultiLanguagePhoneDirectoryParserCase
{
    /** A person who lives on "Bank Street" or "Calle del Banco" is still a person: the street says where, not what. */
    public function testABusinessWordInTheStreetLineDoesNotMakeAPersonABusiness(): void
    {
        $cases = [
            ['en', "SMITH, John\n12 Bank Street\n555-123-4567"],
            ['en', "SMITH, John\n3 Hospital Road\n555-123-4568"],
            ['es', "GARCÍA LÓPEZ, José\nCalle del Banco 4\n555-123-4569"],
            ['es', "GARCÍA LÓPEZ, José\nCalle Hospital 4\n555-123-4570"],
            ['it', "ROSSI, Mario\nVia della Farmacia 3\n555-123-4571"],
        ];

        foreach ($cases as [$language, $content]) {
            $entries = $this->parser->parseContent($content, $language);

            $this->assertCount(1, $entries, $content);
            $this->assertSame('natural', $entries[0]['type'], $content);
        }
    }

    /** A line of text that is neither street nor phone can still say what the business is. */
    public function testADescriptionLineBetweenNameAndStreetStillGivesTheBusinessType(): void
    {
        $entries = $this->parser->parseContent("Casa Lola\nRestaurante\nCalle Luna 3\n555-444-5555", 'es');

        $this->assertCount(1, $entries);
        $this->assertSame('juridical', $entries[0]['type']);
        $this->assertSame('restaurante', $entries[0]['entity']->getBusinessType());
    }

    public function testBusinessIsJuridical(): void
    {
        $entries = $this->parser->parseContent("Farmacia Central\nCalle Luna 3\n555-444-5555", 'es');

        $this->assertCount(1, $entries);
        $this->assertEquals('juridical', $entries[0]['type']);
    }

    public function testCatalogDirectorySetsCountrySourceAndLine(): void
    {
        $parser = MultiLanguagePhoneDirectoryParser::forCatalogDirectory('es_1975_national');

        $entries = $parser->parseContent("\nJuan García López\nCalle Mayor 12");

        $entry = $entries[0]['entity'];
        $this->assertEquals('ES', $entry->getCountryCode());
        $this->assertEquals('es_1975_national', $entry->getSourceDirectoryId());
        $this->assertEquals('es', $entry->getLanguage());
        $this->assertSame(2, $entry->getSourceLine());
    }

    public function testBusinessGetsCountrySourceAndLine(): void
    {
        $parser = MultiLanguagePhoneDirectoryParser::forCatalogDirectory('mx_1960_mexico');

        $entries = $parser->parseContent("Juan Pérez Soto\nCalle Hidalgo 4\n\nFarmacia Guadalajara\nAvenida Juárez 10", 'es');

        $business = $entries[1]['entity'];
        $this->assertEquals('juridical', $entries[1]['type']);
        $this->assertEquals('MX', $business->getCountryCode());
        $this->assertEquals('mx_1960_mexico', $business->getSourceDirectoryId());
        $this->assertSame(4, $business->getSourceLine());
    }

    public function testBusinessTypeIsTheMarkerWordThatMatchedNotASubstring(): void
    {
        // Previously the first marker appearing as a substring anywhere won: "Inca" gave 'inc', "Sanchez" gave 'sa'.
        $entries = $this->parser->parseContent("Banco Inca\nCalle Luna 3\n\nHotel Sanchez\nCalle Sol 5", 'es');

        $this->assertEquals('banco', $entries[0]['entity']->getBusinessType());
        $this->assertEquals('hotel', $entries[1]['entity']->getBusinessType());
    }

    public function testBusinessesAreJuridicalInPortugueseGermanAndItalian(): void
    {
        $cases = [
            'pt' => "Farmácia Lisboa\nRua Augusta 10",
            'de' => "Müller GmbH\nHauptstraße 5",
            'it' => "Trattoria Roma\nVia Appia 7",
        ];

        foreach ($cases as $language => $content) {
            $entries = $this->parser->parseContent($content, $language);

            $this->assertCount(1, $entries, $language);
            $this->assertEquals('juridical', $entries[0]['type'], $language);
        }
    }
}
