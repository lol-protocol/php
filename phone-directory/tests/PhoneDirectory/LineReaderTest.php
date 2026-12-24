<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Exception\InvalidEncodingException;
use PhoneDirectory\Parser\LineReader;
use PHPUnit\Framework\TestCase;

class LineReaderTest extends TestCase
{
    use TemporaryFiles;
    use ExpectedExceptions;

    public function testAMissingFileIsRefusedWhenAskedFor(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('File not found');

        LineReader::assertReadable(sys_get_temp_dir() . '/phonedir_does_not_exist.txt');
    }

    public function testAReadableFileIsReadLineByLine(): void
    {
        $file = $this->temporaryFile("a\nb\n");
        LineReader::assertReadable($file);

        $this->assertSame(["a\n", "b\n"], iterator_to_array(LineReader::read($file), false));
    }

    /** El Bloc de notas guarda «UTF-8 con BOM»: la marca quedaba pegada al primer apellido y no se encontraba al buscarlo. */
    public function testTheByteOrderMarkIsNotPartOfTheFirstLine(): void
    {
        $file = $this->temporaryFile("\xEF\xBB\xBFSMITH, John\n\xEF\xBB\xBFb\n");

        $this->assertSame(["SMITH, John\n", "\xEF\xBB\xBFb\n"], iterator_to_array(LineReader::read($file), false), 'only at the start of the file');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('utf16Marks')]
    public function testAUtf16FileIsRefusedInsteadOfImportedAsGarbage(string $mark, string $encoding): void
    {
        $file = $this->temporaryFile($mark . mb_convert_encoding("SMITH, John\n", $encoding, 'UTF-8'));

        $refusal = $this->assertThrows(InvalidEncodingException::class, fn() => LineReader::assertReadable($file));
        $this->assertStringContainsString('UTF-16', $refusal->getMessage());
    }

    /** @return array<string, array{string, string}> */
    public static function utf16Marks(): array
    {
        return ['little endian (Windows)' => ["\xFF\xFE", 'UTF-16LE'], 'big endian' => ["\xFE\xFF", 'UTF-16BE']];
    }
}
