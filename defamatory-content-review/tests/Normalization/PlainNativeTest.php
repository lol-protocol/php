<?php

namespace Tests\Normalization;

use DefamatoryContentReview\Normalization\{EvasionCleaner, PlainNative};
use PHPUnit\Framework\TestCase;

/** El atajo de EvasionCleaner::clean() para PlainNative da lo mismo que el camino largo, y solo vale en su idioma. */
class PlainNativeTest extends TestCase
{
    public function testEveryLetterIsUnchangedByTheDeepPathInItsOwnLanguages(): void
    {
        foreach (['rus', 'ukr', 'bul', 'ell'] as $language) {
            $letters = mb_str_split(PlainNative::lettersOf($language));
            $this->assertGreaterThan(60, count($letters));
            foreach ($letters as $letter) {
                foreach ([$letter, "$letter$letter", "$letter-$letter", "$letter $letter", "{$letters[0]}$letter{$letters[1]}"] as $probe) {
                    $this->assertTrue(PlainNative::matches($probe, $language), "$probe ($language)");
                    $this->assertSame($probe, EvasionCleaner::deepClean($probe, $language), "$probe ($language)");
                }
            }
        }
    }

    public function testDisguisedWordsStillTakeTheDeepPath(): void
    {
        $this->assertFalse(PlainNative::matches('серо', 'spa')); // cirílico que se ve «cepo»
        $this->assertFalse(PlainNative::matches('козёl', 'rus'));
        $this->assertFalse(PlainNative::matches("ко\u{200B}зел", 'rus'));
        $this->assertSame('cepo', EvasionCleaner::clean('серо', 'spa'));
        $this->assertSame('козел', EvasionCleaner::clean("ко\u{200B}зел", 'rus'));
    }
}
