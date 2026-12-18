<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Exception\DatabaseException;
use PhoneDirectory\Exception\InvalidEncodingException;
use PhoneDirectory\Exception\InvalidLanguageException;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\SurnameKeys;
use PhoneDirectory\Privacy;

/**
 * Tests for potential errors identified through static code analysis.
 * These tests document error conditions and vulnerabilities.
 */
class PotentialErrorsTest extends TestCase
{
    /**
     * ERROR #4 (docs/ERRORES_ENCONTRADOS.md): database constraint violation on migration with NULL country_code
     * Documents that legacy databases with NULL values fail to migrate.
     */
    public function testLegacyDatabaseWithNullCountryCodeFailsMigration(): void
    {
        $db = new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner());
        $db->connect();
        $db->createTable();

        $reflection = new \ReflectionClass($db);
        $pdoProperty = $reflection->getProperty('pdo');
        $pdoProperty->setAccessible(true);
        $pdo = $pdoProperty->getValue($db);

        // This is the vulnerability: NOT NULL constraint prevents legacy data
        $this->expectException(\PDOException::class);
        $this->expectExceptionMessageMatches('/NOT NULL constraint/i');

        $pdo->exec("INSERT INTO phone_directory (full_name, street, country_code) VALUES ('Old Person', 'Old Street', NULL)");
    }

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
     * ERROR #4: Verify basic database operations work
     * These should pass - documenting normal paths that are safe.
     */
    public function testBasicDatabaseInsertAndRetrieve(): void
    {
        $db = new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner());
        $db->connect();
        $db->createTable();

        $entry = new PhoneDirectoryEntry(
            fullName: 'Test User',
            countryCode: 'US',
            street: 'Main Street',
            phoneNumber: '555-1234'
        );

        $id = $db->insert($entry);
        $this->assertGreaterThan(0, $id);

        $retrieved = $db->findById($id);
        $this->assertNotNull($retrieved);
        $this->assertSame('User, Test', $retrieved->getFormattedName());
    }

    /**
     * ERROR #10: Batch insert operations
     * Documents transaction handling in normal cases.
     */
    public function testBatchInsertTransactionHandling(): void
    {
        $db = new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner());
        $db->connect();
        $db->createTable();

        $entries = [
            new PhoneDirectoryEntry('Person 1', 'US', 'Street 1', '555-1111'),
            new PhoneDirectoryEntry('Person 2', 'US', 'Street 2', '555-2222'),
        ];

        $count = $db->insertBatch($entries);
        $this->assertSame(2, $count);
    }

    /**
     * ERROR #11: LIKE wildcard characters in search
     * Documents potential false positive matches with _ and % in names.
     */
    public function testLikeWildcardsBehaviorInSearch(): void
    {
        $db = new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner());
        $db->connect();
        $db->createTable();

        // Names with underscore that could act as SQL wildcards
        $db->insert(new PhoneDirectoryEntry('O_Brien', 'US', 'Street 1', '555-1'));
        $db->insert(new PhoneDirectoryEntry('Ocasion', 'US', 'Street 2', '555-2'));

        // Search for the exact name - this currently uses LIKE with %
        $results = $db->findByName('O_Brien');

        // This might return more than expected due to _ acting as single-char wildcard
        // Documenting the behavior, not asserting it's fixed
        $this->assertIsArray($results);
        $this->assertGreaterThan(0, count($results));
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
     * ERROR #3: a failure part-way through a batch must roll back the rows already written.
     */
    public function testFailedBatchInsertRollsBackEarlierRows(): void
    {
        $db = new PhoneDirectoryPDODatabase('sqlite::memory:', privacy: Privacy::forOwner());
        $db->connect();
        $db->createTable();

        $failing = new class ('Broken Person', 'US', 'Street 2') extends PhoneDirectoryEntry {
            public function getFullName(): string
            {
                throw new \RuntimeException('simulated failure while writing the second row');
            }
        };
        $entries = [new PhoneDirectoryEntry('Valid Person', 'US', 'Street 1'), $failing];

        try {
            $db->insertBatch($entries);
            $this->fail('Expected the batch insert to fail');
        } catch (DatabaseException $e) {
            $this->assertSame(0, $db->count());
        }

        // The connection is usable afterwards: no transaction was left open.
        $this->assertGreaterThan(0, $db->insert(new PhoneDirectoryEntry('Next Person', 'US', 'Street 3')));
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
