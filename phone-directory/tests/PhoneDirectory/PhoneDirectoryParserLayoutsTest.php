<?php

namespace Tests\PhoneDirectory;

/** Reading records with and without blank lines, dwellings and city lines. */
class PhoneDirectoryParserLayoutsTest extends PhoneDirectoryParserCase
{
    public function testParsingTwiceDoesNotKeepTheEntriesAndErrorsOfTheFirstText(): void
    {
        $this->parser->parseContent("SMITH, John\n123 Main Street\n555-123-4567\n\nNO STREET HERE");
        $firstErrors = $this->parser->getErrorsCount();

        $entries = $this->parser->parseContent("SMITH, John\n123 Main Street\n555-123-4567");

        $this->assertCount(1, $entries);
        $this->assertSame(1, $this->parser->getEntriesCount());
        $this->assertSame(0, $this->parser->getErrorsCount(), "the {$firstErrors} error(s) of the first text are gone");
    }

    public function testParseSimpleEntry(): void
    {
        $content = <<<TXT
        SMITH, John
        123 Main Street
        555-123-4567
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(1, $entries);
        $this->assertEquals('Smith, John', $entries[0]->getFormattedName());
        $this->assertStringContainsString('Main Street', $entries[0]->getStreet());
    }

    public function testRecordsWithoutBlankLineBetweenThem(): void
    {
        $content = "HALL, Ruth\n3 Main Street\n555-123-4567\nLEE, Ken\n8 Oak Lane\n555-987-6543";

        $entries = $this->parser->parseContent($content);

        $this->assertCount(2, $entries);
        $this->assertSame('8 Oak Lane', $entries[1]->getStreet());
        $this->assertSame('555-987-6543', $entries[1]->getPhoneNumber());
        $this->assertSame(4, $entries[1]->getSourceLine());
    }

    public function testDwellingLineIsTheStreetAfterTheName(): void
    {
        $entries = $this->parser->parseContent("TAYLOR, Jim\nApt 4 Building 7\n555-123-4567");

        $this->assertCount(1, $entries);
        $this->assertSame('Apt 4 Building 7', $entries[0]->getStreet());
    }

    public function testPhoneOnTheNameLineAndMisreadDigits(): void
    {
        $entries = $this->parser->parseContent("SMITH, John ........ 555-l23-4567\n12 Oak Street");

        $this->assertCount(1, $entries);
        $this->assertSame('Smith, John', $entries[0]->getFormattedName());
        $this->assertSame('555-123-4567', $entries[0]->getPhoneNumber());
    }

    public function testCityLineStaysInItsRecord(): void
    {
        $entries = $this->parser->parseContent("SMITH, John\n12 Oak Street\nSpringfield\n555-123-4567");

        $this->assertCount(1, $entries);
        $this->assertSame('555-123-4567', $entries[0]->getPhoneNumber());
    }
}
