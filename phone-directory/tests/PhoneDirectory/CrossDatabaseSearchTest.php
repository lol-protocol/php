<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;

/** The searches give the same answer on every engine. */
class CrossDatabaseSearchTest extends CrossDatabaseCase
{
    #[DataProvider('databases')]
    public function testSearchIsCaseInsensitiveAndLiteral(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $database->createTable();
        $database->insert(new PhoneDirectoryEntry('GARCÍA LÓPEZ, José', 'ES', 'Calle Mayor 12'));
        $database->insert(new PhoneDirectoryEntry('SMITH, John', 'US', '1 Oak_Avenue'));
        $database->insert(new PhoneDirectoryEntry('JONES, Ann', 'US', '2 Oak Avenue'));

        $this->assertCount(1, $database->findByName('garcía'));
        $this->assertCount(1, $database->findByName('SMITH'));
        $this->assertCount(1, $database->findByStreet('OAK_AVENUE'));
        $this->assertCount(2, $database->findByStreet('oak'));
        $this->assertCount(0, $database->findByName('%'));
        $this->assertCount(1, $database->search(['name' => 'jones', 'street' => 'oak avenue']));
        $database->disconnect();
    }

    #[DataProvider('databases')]
    public function testSearchForPhoneZeroMatchesOnlyThatPhone(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $database->createTable();
        $database->insert(new PhoneDirectoryEntry('SMITH, John', 'US', '1 Oak Avenue', '555-0100'));
        $database->insert(new PhoneDirectoryEntry('JONES, Ann', 'US', '2 Oak Avenue', '0'));

        // '0' used to count as "no criterion" (empty('0') is true) and returned both rows.
        $found = $database->search(['phone' => '0']);

        $this->assertCount(1, $found);
        $this->assertSame('JONES, Ann', $found[0]->getRawName());
        $database->disconnect();
    }

    #[DataProvider('databases')]
    public function testSurnameSoundSearch(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $database->createTable();
        $database->insert(new PhoneDirectoryEntry(fullName: 'Juan Valdez Ruiz', countryCode: 'MX', street: 'Calle Hidalgo 4', language: 'es'));
        $database->insert(new PhoneDirectoryEntry(fullName: 'Ana Baldez Soto', countryCode: 'MX', street: 'Calle Juárez 9', language: 'es'));
        $database->insert(new PhoneDirectoryEntry('SMYTH, Mary', 'US', '2 Oak Avenue'));

        $this->assertCount(2, $database->findBySurnameSound('Valdez', 'es'));
        $this->assertCount(1, $database->findBySurnameSound('Smith'));
        $database->disconnect();
    }

    #[DataProvider('databases')]
    public function testAccentInsensitiveSearchIsConsistentAcrossDatabases(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $database->createTable();
        $database->insert(new PhoneDirectoryEntry('GARCÍA LÓPEZ, José', 'ES', 'Calle Mayor 12'));

        $this->assertCount(1, $database->findByName('garcia'));
        $this->assertCount(1, $database->findByStreet('calle mayor'));
        $database->disconnect();
    }

    #[DataProvider('databases')]
    public function testJuridicalEntityAccentInsensitiveSearch(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new JuridicalEntityPDODatabase($dsn, $user, $password);
        $database->createTable();
        $database->insert(new JuridicalEntity(businessName: 'FARMACIA ÁGUILA', street: 'Avenida Sánchez 3'));

        $this->assertCount(1, $database->findByBusinessName('aguila'));
        $this->assertCount(1, $database->findByStreet('sanchez'));
        $database->disconnect();
    }

    /** PostgreSQL mueve al final la fila que se actualiza: sin ORDER BY, el dueño recibía otra entrada que el visitante. */
    #[DataProvider('databases')]
    public function testAReusedPhoneGivesTheFirstEntryAlsoAfterUpdatingIt(string $dsn, ?string $user, ?string $password): void
    {
        $this->rawConnection($dsn, $user, $password);
        $database = new PhoneDirectoryPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $database->createTable();
        $first = $database->insert(new PhoneDirectoryEntry('SMITH, John', 'US', '1 Oak Avenue', '555-0100'));
        $database->insert(new PhoneDirectoryEntry('JONES, Ann', 'US', '2 Oak Avenue', '555-0100'));
        $database->update(new PhoneDirectoryEntry('SMITH, John', 'US', '3 Oak Avenue', '555-0100', id: $first));

        $this->assertSame($first, $database->findByPhone('555-0100')?->getId());
        $database->disconnect();
    }
}
