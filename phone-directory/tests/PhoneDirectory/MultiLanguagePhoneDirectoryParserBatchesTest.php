<?php

namespace Tests\PhoneDirectory;

use PhoneDirectory\Exception\InvalidLanguageException;
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;

/** Parsing files in batches: same entries, no empty batch, flat memory. */
class MultiLanguagePhoneDirectoryParserBatchesTest extends MultiLanguagePhoneDirectoryParserCase
{
    use TemporaryFiles;
    use ExpectedExceptions;

    /** A directory of $count records: a person, then a business, alternating */
    private static function directoryOf(int $count): string
    {
        $records = [];
        for ($i = 1; $i <= $count; $i++) {
            $records[] = $i % 2 === 0
                ? "Farmacia Central {$i}\nCalle Sol {$i}\n555-" . sprintf('%03d-%04d', $i % 1000, $i)
                : "GARCÍA LÓPEZ, Juan {$i}\nCalle Mayor {$i}\n555-" . sprintf('%03d-%04d', $i % 1000, $i);
        }

        return implode("\n\n", $records) . "\n";
    }

    public function testParseFileInBatchesGivesTheSameEntriesAsParseFile(): void
    {
        $file = $this->temporaryFile(self::directoryOf(25) . "\nSIN CALLE\n");

        $whole = (new MultiLanguagePhoneDirectoryParser())->parseFile($file);

        $parser = new MultiLanguagePhoneDirectoryParser();
        $batches = iterator_to_array($parser->parseFileInBatches($file, 10), false);

        $this->assertSame([10, 10, 5], array_map('count', $batches));
        $this->assertEquals(self::summary($whole), self::summary(array_merge(...$batches)));
        $this->assertSame('es', $parser->getDetectedLanguage());
        $this->assertCount(1, $parser->getErrors(), 'the record with no street is still an error');
        $this->assertSame([], $parser->getEntries(), 'what was handed over is not kept');
    }

    public function testParseFileInBatchesWithAnExactMultipleHasNoEmptyBatch(): void
    {
        $file = $this->temporaryFile(self::directoryOf(20));

        $batches = iterator_to_array((new MultiLanguagePhoneDirectoryParser())->parseFileInBatches($file, 10, 'es'), false);

        $this->assertSame([10, 10], array_map('count', $batches));
    }

    public function testParseFileInBatchesChecksItsArgumentsWhenCalled(): void
    {
        $parser = new MultiLanguagePhoneDirectoryParser();
        $file = $this->temporaryFile();

        foreach ([
            [fn() => $parser->parseFileInBatches('/no/such/file.txt'), \RuntimeException::class],
            [fn() => $parser->parseFileInBatches($file, 0), \InvalidArgumentException::class],
            [fn() => $parser->parseFileInBatches($file, 10, 'nl'), InvalidLanguageException::class],
        ] as [$call, $exception]) {
            $this->assertThrows($exception, $call, 'before the first batch is read');
        }
    }

    public function testParseFileInBatchesKeepsMemoryFlatWhateverTheFileSize(): void
    {
        $file = $this->temporaryFile(self::directoryOf(30000));

        $parser = new MultiLanguagePhoneDirectoryParser();
        $before = memory_get_usage();
        $peak = 0;
        $count = 0;
        foreach ($parser->parseFileInBatches($file, 500, 'es') as $batch) {
            $count += count($batch);
            $peak = max($peak, memory_get_usage() - $before);
        }

        $this->assertSame(30000, $count);
        // parseFile() would keep all 30 000 entries (tens of MB); a batch is a few hundred.
        $this->assertLessThan(8 * 1024 * 1024, $peak);
    }
}
