<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Privacy;

/** Upgrading an old table and sharing a database with the juridical table. */
class PhoneDirectoryDatabaseSchemaTest extends PhoneDirectoryDatabaseCase
{
    use TestDatabases;

    public function testCreateTableAddsMissingColumnsToOldDatabase(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'phonedir_');
        try {
            self::createLegacyDatabase($file, 'John Smith');

            $database = new PhoneDirectoryPDODatabase("sqlite:{$file}", privacy: Privacy::forOwner());
            $database->createTable();
            $database->createTable();

            $old = $database->findById(1);
            $this->assertEquals('John Smith', $old->getRawName());
            $this->assertEquals('US', $old->getCountryCode());
            $this->assertNull($old->getSourceDirectoryId());

            $id = $database->insert(new PhoneDirectoryEntry(
                fullName: 'GARCÍA LÓPEZ, Juan',
                countryCode: 'ES',
                street: 'Calle Mayor 12',
                sourceDirectoryId: 'es_1930_madrid',
                sourceLine: 3
            ));
            $new = $database->findById($id);
            $this->assertEquals('ES', $new->getCountryCode());
            $this->assertEquals(['García', 'López'], $new->getLastNames());
            $this->assertSame(3, $new->getSourceLine());
            $database->disconnect();
        } finally {
            unlink($file);
        }
    }

    public function testIndexesDoNotCollideWithJuridicalTableInSharedDatabase(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'phonedir_');
        try {
            $natural = new PhoneDirectoryPDODatabase("sqlite:{$file}", privacy: Privacy::forOwner());
            $natural->createTable();
            $juridical = new JuridicalEntityPDODatabase("sqlite:{$file}");
            $juridical->createTable();
            $natural->disconnect();
            $juridical->disconnect();

            $pdo = new \PDO("sqlite:{$file}");
            $indexedColumns = $pdo->query("SELECT il.name FROM sqlite_master m, pragma_index_list(m.name) l, pragma_index_info(l.name) il WHERE m.name = 'juridical_entities'")
                ->fetchAll(\PDO::FETCH_COLUMN);
            $pdo = null;

            $this->assertContains('street', $indexedColumns);
            $this->assertContains('phone_number', $indexedColumns);
        } finally {
            unlink($file);
        }
    }
}
