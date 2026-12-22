<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;

/** Pages of people, for a visitor and for the owner. */
class PaginationPeopleTest extends PaginationCase
{
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAVisitorsPagesOfPeopleAreCountedOverWhatTheyCanSee(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner] = $this->people($dsn, $user, $password);

        $seen = $this->assertPagesAddUpTo(fn($limit, $offset) => $visitor->getAll($limit, $offset), 4);

        $this->assertCount(20, $seen, 'the 1930 and 1920 directories');
        $this->assertCount(40, $owner->getAll());

        foreach ([
            'findByName' => fn($l, $o) => $visitor->findByName('garcia', $l, $o),
            'findByStreet' => fn($l, $o) => $visitor->findByStreet('calle mayor', $l, $o),
            'findBySurnameSound' => fn($l, $o) => $visitor->findBySurnameSound('Garcia', 'es', $l, $o),
            'search' => fn($l, $o) => $visitor->search(['name' => 'juan'], $l, $o),
            'search with no criteria' => fn($l, $o) => $visitor->search([], $l, $o),
        ] as $name => $finder) {
            $this->assertEqualsCanonicalizing($seen, $this->assertPagesAddUpTo($finder, 3), $name);
        }

        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTheOwnersPagesAreInOrderAndTheLastOneIsShort(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner] = $this->people($dsn, $user, $password);

        $all = $this->assertPagesAddUpTo(fn($limit, $offset) => $owner->getAll($limit, $offset), 7);

        $this->assertCount(40, $all);
        $this->assertSame(['GARCÍA, Juan 01', 'GARCÍA, Juan 02', 'GARCÍA, Juan 03'], array_slice($all, 0, 3));
        $this->assertCount(3, $owner->findBySourceDirectory('es_1975_national', 3));
        $this->assertCount(4, $owner->findBySourceDirectory('es_1975_national', 5, 6), '10 rows in all: the page after 6 has 4');
        $visitor->disconnect();
        $owner->disconnect();
    }
}
