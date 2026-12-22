<?php

namespace Tests\PhoneDirectory;

/** Several records, separators, streets and phone formats. */
class PhoneDirectoryParserFieldsTest extends PhoneDirectoryParserCase
{
    public function testParseMultipleEntries(): void
    {
        $content = <<<TXT
        ANDERSON, John
        123 Main Street
        555-123-4567

        BAKER, Sarah
        456 Oak Avenue
        555-234-5678

        GARCIA, María
        789 Maple Road
        555-345-6789
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(3, $entries);
        $this->assertEquals('Anderson, John', $entries[0]->getFormattedName());
        $this->assertEquals('Baker, Sarah', $entries[1]->getFormattedName());
        $this->assertEquals('Garcia, María', $entries[2]->getFormattedName());
    }

    public function testParseWithSeparators(): void
    {
        $content = <<<TXT
        SMITH, John
        123 Main Street
        555-123-4567
        =========================================

        JOHNSON, Mary
        456 Oak Avenue
        555-234-5678
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(2, $entries);
    }

    public function testExtractStreetAddress(): void
    {
        $content = <<<TXT
        WILLIAMS, Robert
        321 Pine Street
        555-456-7890
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(1, $entries);
        $entry = $entries[0];
        $this->assertStringContainsString('Pine', $entry->getStreet());
        $this->assertStringContainsString('Street', $entry->getStreet());
    }

    public function testExtractPhoneNumber(): void
    {
        $content = <<<TXT
        DAVIS, Jennifer
        987 Elm Avenue
        555-789-0123
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(1, $entries);
        $this->assertNotNull($entries[0]->getPhoneNumber());
        $this->assertStringContainsString('555', $entries[0]->getPhoneNumber());
    }

    public function testParseEntriesWithoutPhone(): void
    {
        $content = <<<TXT
        TAYLOR, George
        654 Birch Road
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(1, $entries);
        $this->assertNull($entries[0]->getPhoneNumber());
    }

    public function testParseVariousPhoneFormats(): void
    {
        $content = <<<TXT
        SMITH, John
        123 Main Street
        555-123-4567

        JOHNSON, Mary
        456 Oak Avenue
        5551234567

        WILLIAMS, Robert
        789 Pine Road
        555.345.6789
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(3, $entries);
        $this->assertNotNull($entries[0]->getPhoneNumber());
        $this->assertNotNull($entries[1]->getPhoneNumber());
        $this->assertNotNull($entries[2]->getPhoneNumber());
    }
}
