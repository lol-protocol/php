<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Utf8;
use PHPUnit\Framework\TestCase;

class Utf8Test extends TestCase
{
    public function testValidTextIsAccepted(): void
    {
        $this->assertTrue(Utf8::valid('García, José 日本'));
        $this->assertTrue(Utf8::valid(''));
    }

    public function testInvalidBytesAreRefused(): void
    {
        $this->assertFalse(Utf8::valid("Garc\xEDa"));
    }

    public function testAllValidChecksEveryStringAndSkipsTheRest(): void
    {
        $this->assertTrue(Utf8::allValid(['name' => 'José', 'phone' => null, 'n' => 3]));
        $this->assertFalse(Utf8::allValid(['name' => 'José', 'street' => "Calle \xFF"]));
    }
}
