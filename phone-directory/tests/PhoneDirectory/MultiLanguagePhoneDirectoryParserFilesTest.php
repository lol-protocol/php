<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;

/** Parsing a file gives what parsing its content gives; invalid UTF-8. */
class MultiLanguagePhoneDirectoryParserFilesTest extends MultiLanguagePhoneDirectoryParserCase
{
    public function testParseFileMatchesParseContentIncludingLanguageDetection(): void
    {
        $content = "JOSÉ GARCÍA LÓPEZ\nCalle Mayor 12\n555-123-4567\n\nFarmacia Central\nAvenida del Sol 5\n";
        $file = tempnam(sys_get_temp_dir(), 'phonedir_');
        file_put_contents($file, $content);

        try {
            $fileParser = new MultiLanguagePhoneDirectoryParser();
            $fromFile = $fileParser->parseFile($file);
            $fromContent = $this->parser->parseContent($content);

            $summary = fn(array $entries) => array_map(fn($e) => [
                $e['type'],
                $e['type'] === 'juridical' ? $e['entity']->getBusinessName() : $e['entity']->getRawName(),
                $e['entity']->getStreet(),
                $e['entity']->getSourceLine(),
            ], $entries);

            $this->assertCount(2, $fromFile);
            $this->assertEquals($summary($fromContent), $summary($fromFile));
            $this->assertEquals('es', $fileParser->getDetectedLanguage());
        } finally {
            unlink($file);
        }
    }

    public function testInvalidUtf8LineIsAParseErrorNotAnEntry(): void
    {
        $entries = $this->parser->parseContent("Juan Mu\xF1oz\nCalle Mayor 12\n\nAna Pérez\nCalle Sol 5", 'es');

        $this->assertCount(1, $entries);
        $this->assertEquals('Pérez, Ana', $entries[0]['entity']->getFormattedName());
        $this->assertCount(1, $this->parser->getErrors());
        $this->assertEquals('Invalid UTF-8 encoding', $this->parser->getErrors()[0]['reason']);
    }
}
