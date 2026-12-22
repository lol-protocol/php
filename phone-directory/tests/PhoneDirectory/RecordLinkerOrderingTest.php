<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\RecordLinker;
use PhoneDirectory\Privacy;

/** Blocking by initial, and the order of directories by catalog year or year in the id. */
class RecordLinkerOrderingTest extends RecordLinkerCase
{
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
}
