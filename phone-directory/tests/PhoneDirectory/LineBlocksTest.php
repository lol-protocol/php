<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Parser\LineBlocks;
use PHPUnit\Framework\TestCase;

class LineBlocksTest extends TestCase
{
    /**
     * @param list<string> $lines
     * @return list<array<string, mixed>>
     */
    private function split(array $lines): array
    {
        return iterator_to_array(LineBlocks::split(
            $lines,
            static fn (string $line): bool => $line === '---',
            static fn (string $line): ?array => str_contains($line, ';') ? ['text' => $line] : null
        ), false);
    }

    public function testBlankLinesAndSeparatorsCloseTheOpenBlock(): void
    {
        $this->assertSame(
            [['block' => ['Ana', 'Calle 1'], 'start' => 1], ['block' => ['Luis'], 'start' => 5]],
            $this->split(['Ana', ' Calle 1 ', '', '---', 'Luis'])
        );
    }

    public function testASingleLineRecordClosesTheOpenBlockFirstAndKeepsItsLineNumber(): void
    {
        $this->assertSame(
            [['block' => ['Ana'], 'start' => 1], ['single' => ['text' => 'Luis; 555'], 'line' => 2]],
            $this->split(['Ana', 'Luis; 555'])
        );
    }

    public function testTheBlockStartIsTheLineOfItsFirstLine(): void
    {
        $this->assertSame([['block' => ['x', 'y'], 'start' => 3]], $this->split(['', '', 'x', 'y']));
    }

    public function testNothingToSplitGivesNothing(): void
    {
        $this->assertSame([], $this->split([]));
        $this->assertSame([], $this->split(['', '---', '  ']));
    }
}
