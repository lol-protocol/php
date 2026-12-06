<?php

namespace Tests\Dictionary;

use DefamatoryContentReview\Dictionary\WordListScanner;
use PHPUnit\Framework\TestCase;

class StripInsideWordTest extends TestCase
{
    public function testItRemovesTheSeparatorsInsideAWord(): void
    {
        $this->assertSame('halfbreed', WordListScanner::stripInsideWord('half-breed'));
        $this->assertSame('puta', WordListScanner::stripInsideWord("p.u_t'a"));
    }

    /** preg_replace con /u devuelve null ante bytes que no son UTF-8: antes era un TypeError por el tipo de retorno. */
    public function testBytesThatAreNotUtf8DoNotThrow(): void
    {
        $this->assertSame("abc\xC3\x28def", WordListScanner::stripInsideWord("abc\xC3\x28def"));
    }
}
