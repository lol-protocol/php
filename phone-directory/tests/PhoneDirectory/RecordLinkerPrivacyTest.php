<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\RecordLinker;
use PhoneDirectory\Privacy;

/** A visitor gets no link that involves an entry that may be alive. */
class RecordLinkerPrivacyTest extends RecordLinkerCase
{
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
