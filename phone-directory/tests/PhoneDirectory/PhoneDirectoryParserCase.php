<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Parser\PhoneDirectoryParser;

/** Fixture of the PhoneDirectoryParser tests: a parser for English. */
abstract class PhoneDirectoryParserCase extends TestCase
{
    protected PhoneDirectoryParser $parser;

    protected function setUp(): void
    {
        $this->parser = new PhoneDirectoryParser();
    }

    /** Reads $content, checks that it is one record and gives it. */
    protected function onlyEntry(string $content): PhoneDirectoryEntry
    {
        $entries = $this->parser->parseContent($content);
        $this->assertCount(1, $entries);

        return $entries[0];
    }
}
