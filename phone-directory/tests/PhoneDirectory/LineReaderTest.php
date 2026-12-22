<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Parser\LineReader;
use PHPUnit\Framework\TestCase;

class LineReaderTest extends TestCase
{
    public function testAMissingFileIsRefusedWhenAskedFor(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('File not found');

        LineReader::assertReadable(sys_get_temp_dir() . '/phonedir_does_not_exist.txt');
    }

    public function testAReadableFileIsReadLineByLine(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'phonedir_lr_');
        file_put_contents($file, "a\nb\n");
        LineReader::assertReadable($file);

        $this->assertSame(["a\n", "b\n"], iterator_to_array(LineReader::read($file), false));
        unlink($file);
    }
}
