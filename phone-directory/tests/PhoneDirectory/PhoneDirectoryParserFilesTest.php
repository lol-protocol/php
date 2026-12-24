<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Parser\PhoneDirectoryParser;

/** Parsing files, in one go and in batches. */
class PhoneDirectoryParserFilesTest extends PhoneDirectoryParserCase
{
    use TemporaryFiles;
    use ExpectedExceptions;

    public function testParseFile(): void
    {
        $tempFile = $this->temporaryFile(<<<TXT
        MILLER, Betty
        246 Spruce Lane
        555-012-3456

        WILSON, Charles
        913 Oak Street
        555-123-4567
        TXT);

        $entries = $this->parser->parseFile($tempFile);

        $this->assertCount(2, $entries);
    }

    public function testParseFileInBatchesGivesTheSameEntriesAsParseFile(): void
    {
        $records = [];
        for ($i = 1; $i <= 7; $i++) {
            $records[] = "PERSON{$i}, John\n{$i} Main Street\n555-123-" . sprintf('%04d', $i);
        }
        $tempFile = $this->temporaryFile(implode("\n\n", $records));

        $whole = (new PhoneDirectoryParser())->parseFile($tempFile);

        $parser = new PhoneDirectoryParser();
        $batches = iterator_to_array($parser->parseFileInBatches($tempFile, 3), false);

        $this->assertSame([3, 3, 1], array_map('count', $batches));
        $this->assertEquals(
            array_map(fn($e) => $e->getRawName(), $whole),
            array_map(fn($e) => $e->getRawName(), array_merge(...$batches))
        );
        $this->assertSame([], $parser->getEntries(), 'what was handed over is not kept');
    }

    public function testParseFileInBatchesChecksItsArgumentsWhenCalled(): void
    {
        foreach ([
            [fn() => $this->parser->parseFileInBatches('/nonexistent/file.txt'), \RuntimeException::class],
            [fn() => $this->parser->parseFileInBatches(__FILE__, 0), \InvalidArgumentException::class],
        ] as [$call, $exception]) {
            $this->assertThrows($exception, $call, 'before the first batch is read');
        }
    }

    public function testParseFileNotFound(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('File not found');
        $this->parser->parseFile('/nonexistent/file.txt');
    }
}
