<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\RecordLinker;
use PhoneDirectory\Privacy;

class RecordLinkerTest extends TestCase
{
    private function entry(string $name, string $street, string $directory, ?string $phone = null, string $country = 'US'): PhoneDirectoryEntry
    {
        return new PhoneDirectoryEntry(
            fullName: $name,
            countryCode: $country,
            street: $street,
            phoneNumber: $phone,
            sourceDirectoryId: $directory
        );
    }

    public function testLinksSamePersonAfterMoveOrderedByYear(): void
    {
        $later = $this->entry('SMITH, John', '40 Elm Road', 'us_1950_comprehensive');
        $earlier = $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national');

        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([$later, $earlier]);

        $this->assertCount(1, $links);
        $this->assertSame($earlier, $links[0]->earlier);
        $this->assertSame($later, $links[0]->later);
        $this->assertSame(0.6, $links[0]->score);
        $this->assertEquals(['same given name', 'same surname'], $links[0]->evidence);
    }

    public function testInitialAndAbbreviatedSameAddress(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([
            $this->entry('SMITH, J.', '12 Oak St.', 'us_1915_national'),
            $this->entry('SMITH, John', '12 Oak Street', 'us_1950_comprehensive'),
        ]);

        $this->assertCount(1, $links);
        $this->assertSame(0.7, $links[0]->score);
        $this->assertEquals(['matching initial', 'same surname', 'same address'], $links[0]->evidence);
    }

    public function testSimilarSurnameWithSamePhone(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([
            $this->entry('SMYTH, John', '12 Oak Street', 'us_1915_national', '555-123-4567'),
            $this->entry('SMITH, John', '8 Pine Road', 'us_1950_comprehensive', '(555) 123 4567'),
        ]);

        $this->assertCount(1, $links);
        $this->assertSame(0.6, $links[0]->score);
        $this->assertEquals(['same given name', 'similar-sounding surname', 'same phone number'], $links[0]->evidence);
    }

    public function testDifferentGivenNamesAreNotLinked(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([
            $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national'),
            $this->entry('SMITH, Robert', '12 Oak Street', 'us_1950_comprehensive'),
        ]);

        $this->assertSame([], $links);
    }

    public function testSameDirectoryOrCountryMismatchIsNotLinked(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([
            $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national'),
            $this->entry('SMITH, John', '40 Elm Road', 'us_1915_national'),
            $this->entry('SMITH, John', '12 Oak Street', 'uk_1930_comprehensive', null, 'GB'),
        ]);

        $this->assertSame([], $links);
    }

    public function testMinimumScoreIsConfigurable(): void
    {
        $entries = [
            $this->entry('SMYTH, J.', '12 Oak Street', 'us_1915_national'),
            $this->entry('SMITH, John', '8 Pine Road', 'us_1950_comprehensive'),
        ];

        $this->assertSame([], (new RecordLinker(privacy: Privacy::forOwner()))->link($entries));
        $this->assertCount(1, (new RecordLinker(null, 0.3, Privacy::forOwner()))->link($entries));
    }

    public function testLinksAreSortedByScore(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([
            $this->entry('SMITH, John', '12 Oak Street', 'us_1878_ny'),
            $this->entry('SMITH, John', '40 Elm Road', 'us_1915_national'),
            $this->entry('SMITH, John', '12 Oak Street', 'us_1950_comprehensive'),
        ]);

        $this->assertCount(3, $links);
        $this->assertSame(0.85, $links[0]->score);
        $this->assertEquals('us_1878_ny', $links[0]->earlier->getSourceDirectoryId());
        $this->assertEquals('us_1950_comprehensive', $links[0]->later->getSourceDirectoryId());
    }

    public function testLinksEntriesLoadedPerDirectoryFromDatabase(): void
    {
        $database = new PhoneDirectoryPDODatabase(privacy: Privacy::forOwner());
        $database->createTable();
        $database->insert($this->entry('GARCÍA LÓPEZ, José', 'Calle Mayor 12', 'es_1930_madrid', null, 'ES'));
        $database->insert($this->entry('GARCIA LOPEZ, Jose', 'C. Mayor 12', 'es_1975_national', null, 'ES'));
        $database->insert($this->entry('RUIZ, Ana', 'Calle Sol 1', 'es_1975_national', null, 'ES'));

        $entries = array_merge(
            $database->findBySourceDirectory('es_1930_madrid'),
            $database->findBySourceDirectory('es_1975_national')
        );
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link($entries);

        $this->assertCount(1, $links);
        $this->assertSame(0.85, $links[0]->score);
        $this->assertEquals('es_1930_madrid', $links[0]->earlier->getSourceDirectoryId());
    }

    public function testBlockingByInitialDoesNotDropValidLinksWithinACommonSurname(): void
    {
        // Same surname sound, several different given-name initials: blocking must split these into
        // per-initial groups without losing the pairs that share an initial with each other.
        $entries = [
            $this->entry('SMITH, John', '12 Oak Street', 'us_1878_ny'),
            $this->entry('SMITH, J.', '12 Oak Street', 'us_1915_national'),
            $this->entry('SMITH, Mary', '40 Elm Road', 'us_1878_ny'),
            $this->entry('SMITH, M.', '40 Elm Road', 'us_1915_national'),
            $this->entry('SMITH, Robert', '8 Pine Road', 'us_1878_ny'),
        ];

        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link($entries);
        $pairs = array_map(
            fn($l) => $l->earlier->getFirstName() . '-' . $l->later->getFirstName(),
            $links
        );

        $this->assertCount(2, $links);
        $this->assertContains('John-J.', $pairs);
        $this->assertContains('Mary-M.', $pairs);
    }

    public function testUncatalogedDirectoriesOrderByYearEmbeddedInTheId(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([
            $this->entry('SMITH, John', '12 Oak Street', 'custom_2020_springfield'),
            $this->entry('SMITH, John', '12 Oak Street', 'custom_1990_springfield'),
        ]);

        $this->assertCount(1, $links);
        $this->assertEquals('custom_1990_springfield', $links[0]->earlier->getSourceDirectoryId());
        $this->assertEquals('custom_2020_springfield', $links[0]->later->getSourceDirectoryId());
    }

    public function testUncatalogedDirectoriesWithNoYearFallBackToInputOrder(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forOwner()))->link([
            $this->entry('SMITH, John', '12 Oak Street', 'my_directory_a'),
            $this->entry('SMITH, John', '12 Oak Street', 'my_directory_b'),
        ]);

        $this->assertCount(1, $links);
        $this->assertEquals('my_directory_a', $links[0]->earlier->getSourceDirectoryId());
        $this->assertEquals('my_directory_b', $links[0]->later->getSourceDirectoryId());
    }

    // --- who may be linked --------------------------------------------------------------------

    /** The link joins two editions into a profile neither had: a recent edition is held to the entries' rule. */
    public function testAVisitorGetsNoLinkThatInvolvesAnEntryThatMayBeAlive(): void
    {
        $entries = [
            $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national'),
            $this->entry('SMITH, John', '40 Elm Road', 'us_1950_comprehensive'),
        ];
        $visitors = Privacy::forVisitors(new \DateTimeImmutable('2026-10-20'));

        $this->assertSame([], (new RecordLinker(privacy: $visitors))->link($entries));
        $this->assertCount(1, (new RecordLinker(privacy: Privacy::forOwner()))->link($entries));
    }

    public function testAVisitorStillGetsLinksBetweenOldDirectories(): void
    {
        $links = (new RecordLinker(privacy: Privacy::forVisitors(new \DateTimeImmutable('2026-10-20'))))->link([
            $this->entry('SMITH, John', '12 Oak Street', 'us_1878_ny'),
            $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national'),
        ]);

        $this->assertCount(1, $links);
    }

    public function testNotSayingWhoIsAskingMeansTheVisitor(): void
    {
        $recent = [
            $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national'),
            $this->entry('SMITH, John', '40 Elm Road', 'us_1960_comprehensive'),
        ];
        $old = [
            $this->entry('SMITH, John', '12 Oak Street', 'us_1878_ny'),
            $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national'),
        ];

        $this->assertSame([], (new RecordLinker())->link($recent));
        $this->assertCount(1, (new RecordLinker())->link($old));
    }

    /** One that may be alive is dropped before blocking, so it cannot even tie two others together. */
    public function testAnEntryThatMayBeAliveTakesNoPartInAnyLink(): void
    {
        $old1 = $this->entry('SMITH, John', '12 Oak Street', 'us_1878_ny');
        $old2 = $this->entry('SMITH, John', '12 Oak Street', 'us_1915_national');
        $recent = $this->entry('SMITH, John', '12 Oak Street', 'us_1960_comprehensive');

        $links = (new RecordLinker(privacy: Privacy::forVisitors(new \DateTimeImmutable('2026-10-20'))))->link([$old1, $recent, $old2]);

        $this->assertCount(1, $links);
        $this->assertNotSame($recent, $links[0]->earlier);
        $this->assertNotSame($recent, $links[0]->later);
    }
}
