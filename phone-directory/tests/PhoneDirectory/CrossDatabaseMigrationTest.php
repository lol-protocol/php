<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** A legacy table is migrated on every engine. */
class CrossDatabaseMigrationTest extends CrossDatabaseCase
{
    private const LEGACY_ID = [
        'sqlite' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
        'mysql' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'pgsql' => 'SERIAL PRIMARY KEY',
    ];

    #[DataProvider('databases')]
    public function testLegacyTableIsMigrated(string $dsn, ?string $user, ?string $password): void
    {
        $pdo = $this->rawConnection($dsn, $user, $password);
        $pdo->exec('CREATE TABLE phone_directory (
            id ' . self::LEGACY_ID[$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)] . ',
            full_name VARCHAR(255) NOT NULL,
            street VARCHAR(255) NOT NULL,
            phone_number VARCHAR(255),
            record_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )');
        $pdo->exec("INSERT INTO phone_directory (full_name, street) VALUES ('John Smith', '123 Main Street')");
        $pdo = null;

        $database = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $database->createTable();
        $database->createTable();

        $legacy = $database->findByName('John Smith')[0];
        $this->assertEquals('US', $legacy->getCountryCode());
        $this->assertNull($legacy->getSourceLine());

        $id = $database->insert(new PhoneDirectoryEntry(fullName: 'ROSSI, Mario', countryCode: 'IT', street: 'Via Roma 1', sourceLine: 9));
        $this->assertSame(9, $database->findById($id)->getSourceLine());
        $database->disconnect();
    }
}
