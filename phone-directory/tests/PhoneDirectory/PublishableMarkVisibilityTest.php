<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;

/** A marked business is visible to a visitor, until the mark is taken back. */
class PublishableMarkVisibilityTest extends PublishableMarkCase
{
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAVisitorSeesAMarkedBusinessThroughEveryFinderAndOnlyThatOne(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $id] = $this->loaded($dsn, $user, $password);

        $this->assertNull($visitor->findById($id), 'hidden before the mark: "Rosa" is a given name');
        $this->assertSame([], $visitor->getAll());

        $this->assertTrue($owner->markPublishable($id, 'Razón social: Farmacia Rosa, S.L. (Registro Mercantil de Madrid)'));

        $this->assertSame('Farmacia Rosa', $visitor->findById($id)?->getBusinessName());
        $this->assertCount(1, $visitor->getAll(), 'the other one carries a given name and stays hidden');
        $this->assertCount(1, $visitor->findByBusinessName('farmacia'));
        $this->assertCount(1, $visitor->findByStreet('calle mayor'));
        $this->assertCount(1, $visitor->findByBusinessType('farmacia'));
        $this->assertCount(1, $visitor->search(['businessName' => 'rosa']));
        $this->assertSame($id, $visitor->findByPhone('555-0100')?->getId());
        $this->assertSame(1, $visitor->count());
        $this->assertTrue($visitor->findById($id)?->isMarkedPublishable());
        $this->assertTrue($visitor->findById($id)?->toArray()['publishable']);
        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTakingTheMarkBackHidesTheBusinessAgain(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $id] = $this->loaded($dsn, $user, $password);
        $owner->markPublishable($id, 'Registro Mercantil');

        $this->assertTrue($owner->clearPublishable($id));

        $this->assertNull($visitor->findById($id));
        $this->assertNull($owner->getPublishableEvidence($id));
        $this->assertFalse($owner->findById($id)?->isMarkedPublishable());
        $visitor->disconnect();
        $owner->disconnect();
    }
}
