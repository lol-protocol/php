<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;

/** Only the owner records a death, with evidence and a year that fits. */
class PrivacyDatabaseEvidenceTest extends PrivacyDatabaseCase
{
    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testOnlyTheOwnerCanRecordOrTakeBackADeath(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->markDeceased($ids['old'], 1935, 'Esquela');

        foreach ([
            fn() => $visitor->markDeceased($ids['recent'], 1988, 'Esquela'),
            fn() => $visitor->clearDeceased($ids['old']),
            fn() => $visitor->getDeceasedEvidence($ids['old']),
        ] as $i => $call) {
            try {
                $call();
                $this->fail("call {$i}: a database opened for visitors must refuse");
            } catch (\LogicException $e) {
                $this->assertStringContainsString('opened for visitors', $e->getMessage());
            }
        }

        $this->assertNull($visitor->findById($ids['recent']), 'the refused mark left nothing behind');
        $this->assertSame(1935, $owner->findById($ids['old'])?->getDeceasedYear(), 'nor was the other one taken back');
        $forgetful = new PhoneDirectoryPDODatabase($dsn, $user, $password);
        $this->expectException(\LogicException::class);
        $forgetful->markDeceased($ids['recent'], 1988, 'Esquela');
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testADeathNeedsEvidenceAndAYearThatFits(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $thisYear = (int) date('Y');

        $refused = [
            'empty evidence' => [$ids['recent'], 1988, '', 'Say where the death is documented'],
            'blank evidence' => [$ids['recent'], 1988, " \n ", 'Say where the death is documented'],
            'evidence that is a whole document' => [$ids['recent'], 1988, str_repeat('a', 1001), 'longer than 1000'],
            'a year in the future' => [$ids['recent'], $thisYear + 1, 'Esquela', 'must be between 1800 and ' . $thisYear],
            'a year before the catalog' => [$ids['recent'], 1799, 'Esquela', 'must be between 1800'],
            'a death two years before the 1975 directory' => [$ids['recent'], 1973, 'Esquela', 'a different person'],
            'an id of 0' => [0, 1988, 'Esquela', ''],
        ];
        foreach ($refused as $name => [$id, $year, $evidence, $message]) {
            try {
                $owner->markDeceased($id, $year, $evidence);
                $this->fail("{$name}: should have been refused");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($message, $e->getMessage(), $name);
            }
        }
        $this->assertNull($visitor->findById($ids['recent']), 'no refused mark published anything');

        // The year before the directory is the earliest that fits: it lists the people alive when it was compiled.
        $this->assertTrue($owner->markDeceased($ids['recent'], 1974, 'Esquela'));
        // A well-formed mark on an entry that does not exist is not an error: there is nothing to mark.
        $this->assertFalse($owner->markDeceased(987654, 1988, 'Esquela'));
        $this->assertFalse($owner->clearDeceased(987654));
        $visitor->disconnect();
        $owner->disconnect();
    }

    #[DataProviderExternal(CrossDatabaseCase::class, 'databases')]
    public function testTheEvidenceIsOnlyForTheOwnerAndNeverPartOfTheEntry(string $dsn, ?string $user, ?string $password): void
    {
        [$visitor, $owner, $ids] = $this->loaded($dsn, $user, $password);
        $owner->markDeceased($ids['recent'], 1988, '  Esquela de su viuda Carmen, La Vanguardia  ');

        $this->assertSame('Esquela de su viuda Carmen, La Vanguardia', $owner->getDeceasedEvidence($ids['recent']));
        $this->assertNull($owner->getDeceasedEvidence($ids['old']), 'no mark, no evidence');
        $seen = $visitor->findById($ids['recent']);
        $this->assertNotNull($seen);
        $this->assertStringNotContainsString('viuda', json_encode($seen->toArray(), JSON_UNESCAPED_UNICODE));
        $this->assertSame(1988, $seen->toArray()['deceasedYear']);
        $visitor->disconnect();
        $owner->disconnect();
    }
}
