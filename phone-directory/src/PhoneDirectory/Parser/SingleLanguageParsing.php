<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Las puertas de entrada de PhoneDirectoryParser: de un archivo, de un archivo por lotes o de un texto.
 */
trait SingleLanguageParsing
{
    /** @return list<PhoneDirectoryEntry> */
    public function parseFile(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        if (!is_readable($filePath)) {
            throw new \RuntimeException("File is not readable: {$filePath}");
        }

        $this->entries = [];
        $this->parseErrors = [];

        return $this->parseLines(LineReader::read($filePath));
    }

    /**
     * Parse a file and hand its entries over $batchSize at a time, keeping none: memory stays flat however large the
     * file is (parseFile() keeps every entry). Unlike parseFile() it does not clear what was parsed before, and
     * getEntries() does not hold what was handed over; getErrors() grows as the batches are read.
     *
     * The file and the batch size are checked when this is called, not when the first batch is read.
     *
     * @return \Generator<int, list<PhoneDirectoryEntry>> Batches of up to $batchSize entries, in file order
     * @throws \RuntimeException If the file does not exist or is not readable
     * @throws \InvalidArgumentException If $batchSize is below 1
     */
    public function parseFileInBatches(string $filePath, int $batchSize = 1000): \Generator
    {
        self::assertBatchSize($batchSize);
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }
        if (!is_readable($filePath)) {
            throw new \RuntimeException("File is not readable: {$filePath}");
        }

        return self::inBatches($this->streamLines(LineReader::read($filePath)), $batchSize);
    }

    /** @return list<PhoneDirectoryEntry> */
    public function parseContent(string $content): array
    {
        $this->entries = [];
        $this->parseErrors = [];

        return $this->parseLines(explode("\n", $content));
    }

    /**
     * @param iterable<string> $lines
     * @return list<PhoneDirectoryEntry>
     */
    private function parseLines(iterable $lines): array
    {
        foreach ($this->streamLines($lines) as $entry) {
            $this->entries[] = $entry;
        }

        return $this->entries;
    }
}
