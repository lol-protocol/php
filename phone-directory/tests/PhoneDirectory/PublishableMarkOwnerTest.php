<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Privacy;

/** Evidence, only the owner sets the mark, edits leave it alone and old databases are upgraded. */
class PublishableMarkOwnerTest extends PublishableMarkCase
{
    use ExpectedExceptions;

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTheMarkAsksForEvidenceAndOnlyTheOwnerCanSetIt(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $id] = $this->loaded($dsn, $user, $password);

        foreach (['', '   ', str_repeat('x', 1001)] as $evidence) {
            $refusal = $this->assertThrows(\InvalidArgumentException::class, fn() => $owner->markPublishable($id, $evidence));
            $this->assertNotSame('', $refusal->getMessage());
        }
        $this->assertNull($visitor->findById($id), 'a refused mark leaves nothing');
        $this->assertThrows(\InvalidArgumentException::class, fn() => $owner->markPublishable(0, 'Registro'), 'an id of 0');
        $this->assertThrows(\InvalidArgumentException::class, fn() => $owner->clearPublishable(0), 'an id of 0');

        foreach ([
            fn() => $visitor->markPublishable($id, 'Registro'),
            fn() => $visitor->clearPublishable($id),
            fn() => $visitor->getPublishableEvidence($id),
            fn() => (new JuridicalEntityPDODatabase($dsn, $user, $password))->markPublishable($id, 'Registro'),
        ] as $attempt) {
            $refusal = $this->assertThrows(\LogicException::class, $attempt, 'a database opened for visitors must refuse');
            $this->assertStringContainsString('Privacy::forOwner()', $refusal->getMessage());
        }

        $this->assertFalse($owner->markPublishable(987654, 'Registro'), 'no such business');
        $this->assertFalse($owner->clearPublishable(987654));
        $this->assertTrue($owner->markPublishable($id, str_repeat('x', 1000)), 'the longest evidence that fits');
        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testEditingOrInsertingNeverChangesTheMark(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $id] = $this->loaded($dsn, $user, $password);

        // An entity that says it is publishable is not stored as such: the mark comes only with its evidence.
        $copy = $owner->insert((new JuridicalEntity(businessName: 'Taller Rosa', street: 'Calle Sol 5', countryCode: 'ES', sourceDirectoryId: self::RECENT))->withPublishable(true));
        $this->assertFalse($owner->findById($copy)?->isMarkedPublishable());
        $this->assertNull($visitor->findById($copy));

        // Editing a marked business keeps its mark, and editing an unmarked one does not make it publishable.
        $owner->markPublishable($id, 'Registro Mercantil');
        $edited = new JuridicalEntity(businessName: 'Farmacia Rosa 2', street: 'Calle Mayor 14', id: $id, countryCode: 'ES', sourceDirectoryId: self::RECENT);
        $this->assertTrue($owner->update($edited));
        $this->assertTrue($owner->findById($id)?->isMarkedPublishable());
        $this->assertSame('Registro Mercantil', $owner->getPublishableEvidence($id));
        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTheEvidenceIsNotPartOfTheBusiness(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $id] = $this->loaded($dsn, $user, $password);
        $owner->markPublishable($id, '  Registro Mercantil de Madrid, hoja M-12345  ');

        $this->assertSame('Registro Mercantil de Madrid, hoja M-12345', $owner->getPublishableEvidence($id));
        $this->assertStringNotContainsString('Registro', json_encode($visitor->findById($id)?->toArray(), JSON_THROW_ON_ERROR));
        $visitor->disconnect();
        $owner->disconnect();
    }

    /** A database made before the column existed gets it the next time createTable() runs. */
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testADatabaseFromBeforeTheMarkExistedIsUpgraded(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $id] = $this->loaded($dsn, $user, $password);
        $pdo = new \PDO($dsn, $user, $password, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('ALTER TABLE juridical_entities DROP COLUMN publishable_evidence');

        $owner->createTable();

        $this->assertFalse($owner->findById($id)?->isMarkedPublishable());
        $this->assertTrue($owner->markPublishable($id, 'Registro'));
        $this->assertNotNull($visitor->findById($id));
        $this->assertCount(2, $owner->getAll(), 'the rows that were there are still there');
        $visitor->disconnect();
        $owner->disconnect();
    }
}
