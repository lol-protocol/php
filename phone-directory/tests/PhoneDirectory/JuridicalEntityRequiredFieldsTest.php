<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProvider;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Exception\DatabaseException;
use PhoneDirectory\Privacy;

/** A business needs a name and a street to be saved, but an old row without them can still be read. */
class JuridicalEntityRequiredFieldsTest extends JuridicalEntityDatabaseCase
{
    use ExpectedExceptions;
    use TemporaryFiles;

    /** @return array<string, array{string, string}> */
    public static function incomplete(): array
    {
        return [
            'sin calle' => ['Farmacia Sol', ''],
            'calle en blanco' => ['Farmacia Sol', '  '],
            'sin nombre' => ['', 'Calle Luna 5'],
        ];
    }

    #[DataProvider('incomplete')]
    public function testAnIncompleteBusinessIsNotSaved(string $name, string $street): void
    {
        $id = $this->database->insert(new JuridicalEntity('Hotel Plaza', 'Calle Mayor 1'));

        $this->assertThrows(\InvalidArgumentException::class, fn() => $this->database->insert(new JuridicalEntity($name, $street)));
        $this->assertThrows(\InvalidArgumentException::class, fn() => $this->database->update(new JuridicalEntity($name, $street, id: $id)));
        $this->assertThrows(DatabaseException::class, fn() => $this->database->insertBatch([new JuridicalEntity('Taller Norte', 'Calle Mar 2'), new JuridicalEntity($name, $street)]));

        $this->assertSame(1, $this->database->count());
        $this->assertSame('Calle Mayor 1', $this->database->findById($id)?->getStreet());
    }

    public function testAnOldRowWithoutStreetIsStillRead(): void
    {
        $dsn = 'sqlite:' . $this->freePath('.sqlite');
        $owner = new JuridicalEntityPDODatabase($dsn, privacy: Privacy::forOwner());
        $owner->connect();
        $owner->createTable();
        $owner->insert(new JuridicalEntity('Farmacia Sol', 'Calle Luna 5'));
        $owner->disconnect();
        // business_name_folded NULL: the row also goes through the backfill when the database is opened.
        (new \PDO($dsn))->exec("UPDATE juridical_entities SET street = '', business_name_folded = NULL");

        $owner->connect();
        $owner->createTable();

        $this->assertSame(['Farmacia Sol'], array_map(fn($b) => $b->getBusinessName(), $owner->getAll()));
        $owner->disconnect();
    }
}
