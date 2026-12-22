<?php

namespace Tests\PhoneDirectory;

/** Invalid records, the counters and resetting the parser. */
class PhoneDirectoryParserErrorsTest extends PhoneDirectoryParserCase
{
    public function testHandleInvalidEntries(): void
    {
        $content = <<<TXT
        ANDERSON, John
        123 Main Street
        555-123-4567

        Invalid Entry Without Street

        BAKER, Sarah
        456 Oak Avenue
        555-234-5678
        TXT;

        $entries = $this->parser->parseContent($content);

        $this->assertCount(2, $entries);
        $this->assertCount(1, $this->parser->getErrors());
    }

    public function testResetParser(): void
    {
        $content = <<<TXT
        SMITH, John
        123 Main Street
        555-123-4567
        TXT;

        $this->parser->parseContent($content);
        $this->assertCount(1, $this->parser->getEntries());

        $this->parser->reset();
        $this->assertCount(0, $this->parser->getEntries());
    }

    public function testGetEntriesCount(): void
    {
        $content = <<<TXT
        ANDERSON, John
        123 Main Street
        555-123-4567

        BAKER, Sarah
        456 Oak Avenue
        555-234-5678
        TXT;

        $this->parser->parseContent($content);
        $this->assertEquals(2, $this->parser->getEntriesCount());
    }

    public function testGetErrorsCount(): void
    {
        $content = <<<TXT
        ANDERSON, John
        123 Main Street
        555-123-4567

        Invalid Entry Without Address

        BAKER, Sarah
        456 Oak Avenue
        555-234-5678
        TXT;

        $this->parser->parseContent($content);
        $this->assertEquals(1, $this->parser->getErrorsCount());
    }
}
