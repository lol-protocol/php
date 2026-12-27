<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;
use PhoneDirectory\Exception\InvalidEncodingException;
use PhoneDirectory\TextFolding;

class TextFoldingTest extends TestCase
{
    public function testFoldsCaseAndAccents(): void
    {
        $this->assertEquals(TextFolding::fold('garcia lopez'), TextFolding::fold('GARCÍA LÓPEZ'));
    }

    public function testInvisibleCharactersAndRunsOfBlanksDoNotChangeWhatIsFound(): void
    {
        $plain = TextFolding::fold('Calle Mayor 12');

        $this->assertSame($plain, TextFolding::fold("Calle  Mayor\t12 "));
        $this->assertSame($plain, TextFolding::fold("Calle\u{00A0}Mayor\u{2003}12"));
        $this->assertSame(TextFolding::fold('Martín'), TextFolding::fold("Mar\u{200B}tín"));
        $this->assertSame(TextFolding::fold('Martín'), TextFolding::fold("\u{FEFF}Mart\u{00AD}ín"));
    }

    public function testADecomposedAccentFoldsLikeTheComposedOne(): void
    {
        $decomposed = "Jose\u{0301} Garci\u{0301}a";

        $this->assertSame('jose garcia', TextFolding::fold($decomposed));
        $this->assertSame(TextFolding::fold('José García'), TextFolding::fold($decomposed));
    }

    public function testLettersOfOtherScriptsKeepTheirMarks(): void
    {
        // Strip only the marks that sit on a Latin letter: the Cyrillic й is one letter with its breve.
        $this->assertNotSame(TextFolding::fold('и'), TextFolding::fold("\u{0438}\u{0306}"));
    }

    public function testRejectsInvalidUtf8BeforeLowercasingHidesIt(): void
    {
        // Latin-1 "Muñoz": mb_strtolower() would silently turn the ñ byte into '?'.
        $this->expectException(InvalidEncodingException::class);

        TextFolding::fold("Mu\xF1oz");
    }
}
