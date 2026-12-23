<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Privacy;

/** Pages of businesses, one by one, and invalid limits and offsets. */
class PaginationBusinessesTest extends PaginationCase
{
    /** @return array{JuridicalEntityPDODatabase, JuridicalEntityPDODatabase} [visitor, owner]: 40 businesses, 20 with a given name */
    private function businesses(string $dsn, ?string $user, ?string $password): array
    {
        self::emptyDatabase($dsn, $user, $password);
        $owner = new JuridicalEntityPDODatabase($dsn, $user, $password, Privacy::forOwner());
        $owner->createTable();

        for ($i = 1; $i <= 40; $i++) {
            $owner->insert(new JuridicalEntity(
                businessName: ($i % 2 === 0 ? 'Panadería Juan ' : 'Taller ') . sprintf('%02d', $i),
                street: 'Calle Mayor ' . $i,
                businessType: 'taller',
                countryCode: 'ES',
                sourceDirectoryId: self::DIRECTORIES[intdiv($i, 2) % 4]
            ));
        }

        return [new JuridicalEntityPDODatabase($dsn, $user, $password, Privacy::forVisitors(self::today())), $owner];
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAVisitorsPagesOfBusinessesDoNotComeUpShortForTheOnesWithAGivenName(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner] = $this->businesses($dsn, $user, $password);

        $seen = $this->assertPagesAddUpTo(fn($limit, $offset) => $visitor->getAll($limit, $offset), 4);

        $this->assertCount(30, $seen, '20 with no given name and 10 with one in an old directory');
        $this->assertCount(40, $owner->getAll());

        foreach ([
            'findByBusinessName' => fn($l, $o) => $visitor->findByBusinessName('a', $l, $o),
            'findByStreet' => fn($l, $o) => $visitor->findByStreet('calle mayor', $l, $o),
            'findByBusinessType' => fn($l, $o) => $visitor->findByBusinessType('taller', $l, $o),
            'search' => fn($l, $o) => $visitor->search(['businessType' => 'taller'], $l, $o),
        ] as $name => $finder) {
            $this->assertEqualsCanonicalizing($seen, $this->assertPagesAddUpTo($finder, 3), $name);
        }

        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAPageOfSizeOneWalksTheWholeResult(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner] = $this->people($dsn, $user, $password);

        $this->assertCount(20, $this->assertPagesAddUpTo(fn($limit, $offset) => $visitor->getAll($limit, $offset), 1));

        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testAnInvalidLimitOrOffsetIsRefused(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner] = $this->people($dsn, $user, $password);

        foreach ([[0, 0], [-1, 0], [5, -1]] as [$limit, $offset]) {
            try {
                $visitor->getAll($limit, $offset);
                $this->fail("limit {$limit}, offset {$offset} should be refused");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('must', $e->getMessage());
            }
        }

        $visitor->disconnect();
        $owner->disconnect();
    }
}
