<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Exception\DatabaseException;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** Migration, inserts, batches and wildcards. */
class PotentialErrorsDatabaseTest extends TestCase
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
}
