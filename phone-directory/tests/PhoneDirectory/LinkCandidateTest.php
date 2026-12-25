<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\LinkCandidate;
use PhoneDirectory\Privacy;
use PhoneDirectory\RecordLinker;

final class LinkCandidateTest extends TestCase
{
    public function testItKeepsTheTextsReadyToCompare(): void
    {
        $candidate = new LinkCandidate(new PhoneDirectoryEntry('DE LA PEÑA, José', 'US', '12 Oak Avenue', '555 12-34'), 'jose');

        $this->assertSame(['pena', '12 oak ave', '5551234'], [$candidate->surname, $candidate->street, $candidate->phone]);
    }

    public function testAGivenNameFitsItselfAndItsInitialOnly(): void
    {
        $fits = fn(string $a, string $b): bool => $this->candidate($a)->givenNameFits($this->candidate($b));

        $this->assertTrue($fits('john', 'john'));
        $this->assertTrue($fits('john', 'j'));
        $this->assertTrue($fits('j', 'john'));
        $this->assertFalse($fits('john', 'james'));
        $this->assertFalse($fits('john', 'm'));
        $this->assertFalse($fits('john', 'jo'));
    }

    public function testALinkThatJustReachesTheMinimumScoreIsKept(): void
    {
        $entries = [
            new PhoneDirectoryEntry('Smith, John', 'US', '1 Oak Avenue', sourceDirectoryId: 'custom_1920_a'),
            new PhoneDirectoryEntry('Smith, John', 'US', '9 Elm Lane', sourceDirectoryId: 'custom_1925_a'),
        ];
        $links = fn(float $minimum): int => count((new RecordLinker(minimumScore: $minimum, privacy: Privacy::forOwner()))->link($entries));

        $this->assertSame([1, 1, 0], [$links(0.0), $links(0.6), $links(0.61)]);
    }

    private function candidate(string $givenName): LinkCandidate
    {
        return new LinkCandidate(new PhoneDirectoryEntry('Smith, John', 'US', '1 Oak Avenue'), $givenName);
    }
}
