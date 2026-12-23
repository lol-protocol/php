<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Parser\RegexAlternation;

class RegexAlternationTest extends TestCase
{
    public function testJoinsTheLiteralsWithABar(): void
    {
        $this->assertSame('calle|av\.|c\/', RegexAlternation::of(['calle', 'av.', 'c/']));
    }

    public function testNoLiteralsGiveTheEmptyString(): void
    {
        $this->assertSame('', RegexAlternation::of([]));
    }

    public function testTheEscapedLiteralsMatchOnlyThemselves(): void
    {
        $pattern = '/^(?:' . RegexAlternation::of(['a.b', 'c+']) . ')$/';

        $this->assertSame(1, preg_match($pattern, 'a.b'));
        $this->assertSame(0, preg_match($pattern, 'axb'));
        $this->assertSame(1, preg_match($pattern, 'c+'));
        $this->assertSame(0, preg_match($pattern, 'cc'));
    }

    public function testWholeWordsDoNotMatchInsideAnotherWordButMatchAWordThatEndsInASlash(): void
    {
        $regex = '/' . RegexAlternation::wholeWords(['calle', 'c/']) . '/iu';

        $this->assertSame(1, preg_match($regex, 'c/ Mayor 1'));
        $this->assertSame(1, preg_match($regex, 'Mi Calle 1'));
        $this->assertSame(0, preg_match($regex, 'Callejón 1'));
        $this->assertSame(0, preg_match($regex, 'Étcalle 1'));
    }
}
