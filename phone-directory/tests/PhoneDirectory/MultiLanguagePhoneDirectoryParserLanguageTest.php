<?php

namespace Tests\PhoneDirectory;

/** Detecting the language of a directory, and reading names with it. */
class MultiLanguagePhoneDirectoryParserLanguageTest extends MultiLanguagePhoneDirectoryParserCase
{
    public function testSpanishNaturalPersonGetsTwoSurnames(): void
    {
        $content = "JOSÉ GARCÍA LÓPEZ\nCalle Mayor 12\n555-123-4567\n\nANA MARÍA PÉREZ RUIZ\nAvenida del Sol 5\n555-222-3333";

        $entries = $this->parser->parseContent($content);

        $this->assertEquals('es', $this->parser->getDetectedLanguage());
        $this->assertCount(0, $this->parser->getErrors());
        $this->assertCount(2, $entries);
        $this->assertEquals('natural', $entries[0]['type']);
        $this->assertEquals(['García', 'López'], $entries[0]['entity']->getLastNames());
        $this->assertEquals('Pérez Ruiz, Ana María', $entries[1]['entity']->getFormattedName());
    }

    public function testEnglishAddressContainingAmbiguousWordIsNotMisdetected(): void
    {
        // "Plaza" is a genuine Spanish street marker, but also an ordinary English street name/word;
        // an otherwise-English directory shouldn't be misdetected as Spanish just because of it.
        $content = "John Michael Smith\n40 West Plaza\n555-111-2222\n\nRobert Allen Carter\n12 East Plaza\n555-333-4444";

        $entries = $this->parser->parseContent($content);

        $this->assertEquals('en', $this->parser->getDetectedLanguage());
        $this->assertEquals(['Smith'], $entries[0]['entity']->getLastNames());
        $this->assertEquals('Smith, John Michael', $entries[0]['entity']->getFormattedName());
    }

    public function testNoRecognizedMarkersDefaultsToEnglish(): void
    {
        $content = "Robert Miller\n123 Somewhere\n\nJohn Carter\n40 Elsewhere";

        $this->parser->parseContent($content);

        $this->assertEquals('en', $this->parser->getDetectedLanguage());
    }

    public function testGenuineSpanishContentIsStillDetectedWithOnlyOneMarker(): void
    {
        $this->parser->parseContent("Juan García López\nCalle Mayor 12");

        $this->assertEquals('es', $this->parser->getDetectedLanguage());
    }

    public function testGermanCompoundStreetIsDetected(): void
    {
        $entries = $this->parser->parseContent("Hans Müller\nHauptstraße 5\n\nKarl Weber\nLindenallee 9", 'de');

        $this->assertCount(2, $entries);
        $this->assertEquals('Hauptstraße 5', $entries[0]['entity']->getStreet());
        $this->assertEquals('Lindenallee 9', $entries[1]['entity']->getStreet());
    }
}
