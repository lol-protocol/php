<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;
use PHPUnit\Framework\TestCase;

/** El espacio duro, los demás separadores de Unicode y la marca BOM no quedan pegados a nombres ni calles. */
class LineSpacesTest extends TestCase
{
    public function testHardSpacesAndByteOrderMarkAreNotPartOfTheRecord(): void
    {
        $content = "\u{FEFF}SMITH,\u{00A0}John\u{00A0}\n12\u{2003}Oak\u{202F}Street\u{3000}\n555-123-4567";

        $entries = (new MultiLanguagePhoneDirectoryParser())->parseContent($content, 'en');

        self::assertCount(1, $entries);
        self::assertSame('SMITH, John', $entries[0]['entity']->getRawName());
        self::assertSame('12 Oak Street', $entries[0]['entity']->getStreet());
        self::assertSame('555-123-4567', $entries[0]['entity']->getPhoneNumber());
    }

    public function testTextThatIsNotUtf8IsLeftAsItCame(): void
    {
        self::assertSame("Jos\xE9", \PhoneDirectory\Parser\LineSpaces::trim(" Jos\xE9 "));
    }
}
