<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\SurnameKeys;

class SurnameKeysTest extends TestCase
{
    public function testSoundexMatchesNearSpellings(): void
    {
        $this->assertSame(SurnameKeys::soundex('Smith'), SurnameKeys::soundex('Smyth'));
        $this->assertSame(SurnameKeys::soundex('Schmidt'), SurnameKeys::soundex('Schmitt'));
        $this->assertSame(SurnameKeys::soundex('Müller'), SurnameKeys::soundex('Mueller'));
        $this->assertNotSame(SurnameKeys::soundex('Smith'), SurnameKeys::soundex('Jones'));
    }

    public function testSoundexIgnoresAccentsAndCase(): void
    {
        $this->assertSame(SurnameKeys::soundex('GONZÁLEZ'), SurnameKeys::soundex('gonzales'));
    }

    /** Antes estas letras se perdían: «Șerban» quedaba como «erban», E615, y no sonaba igual que «Serban». */
    #[\PHPUnit\Framework\Attributes\DataProvider('surnamesWithLettersOfOtherAlphabets')]
    public function testSoundexKeepsTheMarkedLettersOfEveryLatinAlphabet(string $written, string $plain): void
    {
        $this->assertSame(soundex($plain), SurnameKeys::soundex($written));
    }

    /** @return array<string, array{string, string}> */
    public static function surnamesWithLettersOfOtherAlphabets(): array
    {
        return [
            'rumano, ș' => ["\u{218}erban", 'Serban'],
            'rumano, ț' => ["\u{21A}urcanu", 'Turcanu'],
            'letón' => ["\u{136}\u{113}ni\u{146}\u{161}", 'Kenins'],
            'galés' => ["\u{174}yn", 'Wyn'],
        ];
    }

    public function testSoundexKeepsEveryLatinLetterThatIsABaseWithMarks(): void
    {
        foreach (["\u{109}" => 'c', "\u{1E7}" => 'g', "\u{1B0}" => 'u', "\u{233}" => 'y'] as $letter => $base) {
            $this->assertSame(soundex($base . 'ara'), SurnameKeys::soundex($letter . 'ara'));
        }
    }

    public function testSoundexOfEmptyIsNull(): void
    {
        $this->assertNull(SurnameKeys::soundex(null));
        $this->assertNull(SurnameKeys::soundex(''));
    }

    public function testSpanishKeyMatchesInitialBV(): void
    {
        $this->assertNotSame(SurnameKeys::soundex('Valdez'), SurnameKeys::soundex('Baldez'));
        $this->assertSame(SurnameKeys::languageKey('Valdez', 'es'), SurnameKeys::languageKey('Baldez', 'es'));
        $this->assertSame(SurnameKeys::languageKey('Hernández', 'es'), SurnameKeys::languageKey('Ernandez', 'es'));
    }

    public function testLanguageKeyIsNullWithoutSupportedLanguage(): void
    {
        $this->assertNull(SurnameKeys::languageKey('Smith', null));
        $this->assertNull(SurnameKeys::languageKey('Smith', 'en'));
    }

    public function testRootSkipsParticles(): void
    {
        $this->assertSame('Cruz', SurnameKeys::root('de la Cruz'));
        $this->assertSame('García', SurnameKeys::root('García López'));
        $this->assertSame('Rohe', SurnameKeys::root('van der Rohe'));
        $this->assertNull(SurnameKeys::root('de la'));
    }
}
