<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Database\RowValues;

class RowValuesTest extends TestCase
{
    public function testStringsReadAsTheColumnOrTheDefault(): void
    {
        $row = ['a' => 'x', 'n' => null, 'i' => 7];

        $this->assertSame('x', RowValues::string($row, 'a'));
        $this->assertSame('', RowValues::string($row, 'n'));
        $this->assertSame('US', RowValues::string($row, 'missing', 'US'));
        $this->assertSame('7', RowValues::string($row, 'i'));
        $this->assertNull(RowValues::nullableString($row, 'n'));
        $this->assertNull(RowValues::nullableString(['a' => [1]], 'a'));
    }

    public function testZeroAndTheEmptyStringAreValues(): void
    {
        $this->assertSame('0', RowValues::nullableString(['a' => '0'], 'a'));
        $this->assertSame('', RowValues::nullableString(['a' => ''], 'a'));
        $this->assertSame(0, RowValues::nullableInt(['a' => '0'], 'a'));
    }

    public function testIntsComeFromNumericText(): void
    {
        $this->assertSame(12, RowValues::int(['a' => '12'], 'a'));
        $this->assertSame(5, RowValues::int(['a' => 'abc'], 'a', 5));
        $this->assertNull(RowValues::nullableInt(['a' => null], 'a'));
    }

    public function testFetchedGivesNullWhenThereIsNoRow(): void
    {
        $this->assertNull(RowValues::fetched(false));
        $this->assertSame(['id' => 1], RowValues::fetched(['id' => 1]));
    }

    public function testDateTimeReadsTheColumn(): void
    {
        $this->assertSame('2020-01-02', RowValues::dateTime(['d' => '2020-01-02 03:04:05'], 'd')->format('Y-m-d'));
    }
}
