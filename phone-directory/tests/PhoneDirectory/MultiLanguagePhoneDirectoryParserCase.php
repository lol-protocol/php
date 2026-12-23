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

    /**
     * Each content, read in its language, gives one entry of that type.
     *
     * @param 'natural'|'juridical' $type
     * @param list<array{string, string}> $cases language and content
     */
    protected function assertEachIsOne(string $type, array $cases): void
    {
        foreach ($cases as [$language, $content]) {
            $entries = $this->parser->parseContent($content, $language);

            $this->assertCount(1, $entries, $content);
            $this->assertSame($type, $entries[0]['type'], $content);
        }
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
