<?php

namespace Tests\PhoneDirectory;

/** Telling a person from a business: surnames, markers and common words. */
class MultiLanguagePhoneDirectoryParserNaturalOrJuridicalTest extends MultiLanguagePhoneDirectoryParserCase
{
    public function testSurnameContainingStreetAbbreviationIsNotStreet(): void
    {
        $entries = $this->parser->parseContent("Robert Johnston\n12 Oak Avenue\n555-111-2222", 'en');

        $this->assertCount(1, $entries);
        $this->assertEquals('12 Oak Avenue', $entries[0]['entity']->getStreet());
        $this->assertEquals(['Johnston'], $entries[0]['entity']->getLastNames());
    }

    public function testNameContainingEntityMarkerIsNotJuridical(): void
    {
        $entries = $this->parser->parseContent("Sara Espinosa\nCalle Luna 3\n555-444-5555", 'es');

        $this->assertCount(1, $entries);
        $this->assertEquals('natural', $entries[0]['type']);
    }

    /**
     * "BANK, Henry" is a person whose surname is a business word: filed as a business he would leave Privacy,
     * which only covers persons, and a visitor would get his name, street and phone from a 1960 directory.
     */
    public function testSurnameThatIsABusinessWordFollowedByAGivenNameIsNatural(): void
    {
        $cases = [
            ['en', "BANK, Henry\n12 Main Street\n555-123-4567"],
            ['en', 'STORE, Mary, 12 Main Street, 555-123-4568'],
            ['es', "HOSPITAL, Joan\nCalle Mayor 12\n555-123-4569"],
            ['es', "BANCO, Luis\nCalle Mayor 13\n555-123-4570"],
            ['it', "ALBERGO, Giovanni\nVia Roma 12\n555-123-4571"],
            ['de', "BANK, Hans\nHauptstrasse 12\n555-123-4572"],
            ['pt', "LOJA, Manuel\nRua Nova 12\n555-123-4573"],
        ];

        foreach ($cases as [$language, $content]) {
            $entries = $this->parser->parseContent($content, $language);

            $this->assertCount(1, $entries, $content);
            $this->assertSame('natural', $entries[0]['type'], $content);
        }
    }

    public function testBusinessNamesWithACommaAreStillBusinesses(): void
    {
        $cases = [
            ['en', "BANK OF AMERICA, N.A.\n12 Main Street\n555-123-4574"],
            ['en', "Hotel Reina, Ltd\n12 Main Street\n555-123-4575"],
            ['es', "Banco Inca, S.A.\nCalle Mayor 14\n555-123-4576"],
            ['es', "Hotel Sanchez\nCalle Sol 5\n555-123-4577"],
        ];

        foreach ($cases as [$language, $content]) {
            $entries = $this->parser->parseContent($content, $language);

            $this->assertCount(1, $entries, $content);
            $this->assertSame('juridical', $entries[0]['type'], $content);
        }
    }

    /** Family firms and trades without a legal form ("Smith & Sons", "Hnos. García") are businesses, not persons. */
    public function testFamilyFirmsAndTradesWithoutALegalFormAreBusinesses(): void
    {
        $cases = [
            ['en', "Smith & Sons\n12 Main Street\n555-123-4580"],
            ['en', "Jones Bros\n12 Main Street\n555-123-4581"],
            ['en', "Allen Plumbing\n12 Main Street\n555-123-4582"],
            ['es', "Hermanos García\nCalle Mayor 12\n555-123-4583"],
            ['es', "García Hnos.\nCalle Mayor 13\n555-123-4584"],
            ['es', "Taller Pérez\nCalle Mayor 14\n555-123-4585"],
            ['fr', "Dupont Frères\n3 rue Victor Hugo\n555-123-4586"],
            ['pt', "Silva & Filhos\nRua Nova 12\n555-123-4587"],
            ['de', "Müller Söhne\nHauptstrasse 12\n555-123-4588"],
            ['it', "Rossi Fratelli\nVia Roma 12\n555-123-4589"],
        ];

        foreach ($cases as [$language, $content]) {
            $entries = $this->parser->parseContent($content, $language);

            $this->assertCount(1, $entries, $content);
            $this->assertSame('juridical', $entries[0]['type'], $content);
        }
    }

    /** The new words do not turn ordinary surnames into businesses. */
    public function testCommonSurnamesAreStillPersons(): void
    {
        $cases = [
            ['en', "BAKER, John\n12 Main Street\n555-123-4590"],
            ['en', "Mary Miller\n12 Main Street\n555-123-4591"],
            ['es', "Sara Herrero\nCalle Luna 3\n555-123-4592"],
            ['es', "SERVICIO, Luis\nCalle Mayor 12\n555-123-4593"],
        ];

        foreach ($cases as [$language, $content]) {
            $entries = $this->parser->parseContent($content, $language);

            $this->assertCount(1, $entries, $content);
            $this->assertSame('natural', $entries[0]['type'], $content);
        }
    }
}
