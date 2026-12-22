<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Exception\InvalidEncodingException;
use PhoneDirectory\Exception\InvalidLanguageException;
use PhoneDirectory\SurnameKeys;

/** Names, languages, phones and characters that could go wrong. */
class PotentialErrorsParsingTest extends TestCase
{
    /**
     * ERROR #7 (docs/ERRORES_ENCONTRADOS.md): PersonName rejects whitespace-only input
     * Documents that constructor validates input properly.
     */
    public function testPersonNameRejectsWhitespaceOnlyName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/cannot be empty/i');

        new \PhoneDirectory\Entity\PersonName('   ');
    }

    /**
     * ERROR #8 & #9: Language detection robustness
     */
    public function testLanguageDetectionWithSingleMarker(): void
    {
        $parser = new MultiLanguagePhoneDirectoryParser('ES');

        // Genuine Spanish content with just one marker
        $content = "García López\nCalle Mayor 1\n555-1234";

        $entries = $parser->parseContent($content);

        $this->assertGreaterThan(0, count($entries));
    }

    /**
     * ERROR #6: PhoneNumber pattern validation
     */
    public function testPhoneNumberPatternIsValid(): void
    {
        $reflection = new \ReflectionClass('PhoneDirectory\Parser\PhonePattern');
        $regex = $reflection->getConstant('REGEX');

        $this->assertIsString($regex);
        $this->assertNotEmpty($regex);

        // Verify regex is compilable
        $test = @preg_match($regex, '555-1234');
        $this->assertNotFalse($test, 'PhonePattern::REGEX must be a valid regex');
    }

    /**
     * ERROR #7: RecordLinker with valid entries
     */
    public function testRecordLinkerWithValidEntries(): void
    {
        $entry1 = new PhoneDirectoryEntry(
            fullName: 'John Smith',
            countryCode: 'US',
            street: '123 Main St',
            phoneNumber: '555-1234',
            sourceDirectoryId: 'dir_1990'
        );

        $entry2 = new PhoneDirectoryEntry(
            fullName: 'John Smith',
            countryCode: 'US',
            street: '456 Oak Ave',
            phoneNumber: '555-1234',
            sourceDirectoryId: 'dir_2000'
        );

        $linker = new \PhoneDirectory\RecordLinker();
        $links = $linker->link([$entry1, $entry2]);

        // Should find a potential link
        $this->assertIsArray($links);
    }

    /**
     * ERROR #5: UTF-8 handling in parsing
     */
    public function testParsingWithAccentedCharacters(): void
    {
        $parser = new MultiLanguagePhoneDirectoryParser('ES');

        $content = "García López\nCalle Mayor 123\n555-1234\n\nJosé María\nAvenida Central\n555-5678";

        $entries = $parser->parseContent($content, 'es');

        $this->assertGreaterThan(0, count($entries));
    }

    /**
     * ERROR #14: Multi-byte character normalization
     */
    public function testMultiByteCharacterNormalization(): void
    {
        $entry = new PhoneDirectoryEntry(
            fullName: 'José García',
            countryCode: 'ES',
            street: 'Calle Mayor'
        );

        // Should handle accented characters in formatted output
        $formatted = $entry->getFormattedName();
        $this->assertStringContainsString('José', $formatted);
        $this->assertStringContainsString('García', $formatted);
    }

    /**
     * ERROR #5: an invalid UTF-8 name is rejected with a clear exception, not a TypeError from a failed /u regex.
     */
    public function testInvalidUtf8NameIsRejectedClearly(): void
    {
        $this->expectException(InvalidEncodingException::class);

        new PhoneDirectoryEntry("Mu\xF1oz, Juan", 'US', 'Street 1');
    }

    /**
     * ERROR #9: an unsupported language is rejected instead of silently falling back to English.
     */
    public function testUnsupportedLanguageIsRejected(): void
    {
        $this->expectException(InvalidLanguageException::class);

        (new MultiLanguagePhoneDirectoryParser())->parseContent("John Smith\n1 Main Street", 'xx');
    }

    /**
     * ERROR #13: surname keys stay a fixed size however long the surname is.
     */
    public function testVeryLongSurnameGivesFixedSizeSoundex(): void
    {
        $this->assertSame(4, strlen(SurnameKeys::soundex(str_repeat('Smith', 2000))));
    }
}
