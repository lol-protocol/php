<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;

/** Fixture of the MultiLanguagePhoneDirectoryParser tests. */
abstract class MultiLanguagePhoneDirectoryParserCase extends TestCase
{
    protected MultiLanguagePhoneDirectoryParser $parser;

    protected function setUp(): void
    {
        $this->parser = new MultiLanguagePhoneDirectoryParser();
    }

    protected static function summary(array $entries): array
    {
        return array_map(fn($e) => [
            $e['type'],
            $e['type'] === 'juridical' ? $e['entity']->getBusinessName() : $e['entity']->getRawName(),
            $e['entity']->getStreet(),
            $e['entity']->getPhoneNumber(),
            $e['entity']->getSourceLine(),
        ], $entries);
    }
}
