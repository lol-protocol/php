<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Words;
use PHPUnit\Framework\TestCase;

class WordsTest extends TestCase
{
    public function testSplitsOnAnyRunOfWhitespaceAndSkipsTheEnds(): void
    {
        $this->assertSame(['de', 'la', 'Cruz'], Words::split("  de \t la\u{00A0}\n Cruz  "));
    }

    public function testNothingToSplitGivesNoWords(): void
    {
        $this->assertSame([], Words::split(''));
        $this->assertSame([], Words::split('   '));
        $this->assertSame([], Words::split("\xFF\xFE"));
    }

    public function testTitleCaseIgnoresTheCaseOfTheInput(): void
    {
        $this->assertSame('García', Words::title('GARCÍA'));
        $this->assertSame('Ñandú', Words::title('ñANDÚ'));
    }
}
