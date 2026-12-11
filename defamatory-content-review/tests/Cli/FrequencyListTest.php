<?php

namespace Tests\Cli;

use DefamatoryContentReview\Cli\FrequencyList;
use PHPUnit\Framework\TestCase;

class FrequencyListTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'freq');
        file_put_contents($this->file, "de 100\n\nLa 90\nque 80\nla 70\nel 60\n");
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    public function testWordsAreRankedFromOneSkippingBlankLines(): void
    {
        $this->assertSame([1 => 'de', 2 => 'La', 3 => 'que', 4 => 'la', 5 => 'el'], iterator_to_array(FrequencyList::words($this->file)));
    }

    public function testLimitCutsTheList(): void
    {
        $this->assertSame([1 => 'de', 2 => 'La'], iterator_to_array(FrequencyList::words($this->file, 2)));
        $this->assertSame([1 => 'de'], iterator_to_array(FrequencyList::words($this->file, 0)), 'el mínimo es 1');
    }

    public function testRanksAreLowercaseAndKeepTheFirstOccurrence(): void
    {
        $ranks = FrequencyList::ranks($this->file);

        $this->assertSame(['de' => 1, 'la' => 2, 'que' => 3, 'el' => 5], $ranks);
    }
}
