<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Parser\PhoneDirectoryParser;

/** Fixture of the PhoneDirectoryParser tests: a parser for English. */
abstract class PhoneDirectoryParserCase extends TestCase
{
    protected PhoneDirectoryParser $parser;

    protected function setUp(): void
    {
        $this->parser = new PhoneDirectoryParser();
    }
}
