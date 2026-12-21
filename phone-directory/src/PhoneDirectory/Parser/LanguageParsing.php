<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Exception\InvalidLanguageException;

/**
 * Las puertas de entrada de MultiLanguagePhoneDirectoryParser: de un archivo, de un archivo por lotes o de un texto,
 * con el idioma dado o detectado.
 *
 * @phpstan-import-type ParsedEntry from MultiLanguagePhoneDirectoryParser
 */
trait LanguageParsing
{
    /** @return list<ParsedEntry> */
    public function parseFile(string $filePath, ?string $language = null): array
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        // Two streaming passes (detect, then parse) instead of holding the whole file in memory.
        $language ??= $this->languages->detect(LineReader::read($filePath));

        return $this->parseLines(LineReader::read($filePath), $language);
    }

    /**
     * Parse a file and hand its entries over $batchSize at a time, without ever holding the whole file's
     * entries: memory stays flat however large the directory is (parseFile() keeps every entry, about 1.8 KB each).
     *
     * The file, the batch size and the language are checked when this is called, not when the first batch is read.
     * While the batches are read, getErrors() grows and getDetectedLanguage() is set; getEntries() stays empty,
     * because an entry that has been handed over is not kept.
     *
     * @return \Generator<int, list<ParsedEntry>> Batches of up to $batchSize entries, in file order
     * @throws \RuntimeException If the file does not exist
     * @throws \InvalidArgumentException If $batchSize is below 1 or the language is unsupported
     */
    public function parseFileInBatches(string $filePath, int $batchSize = 1000, ?string $language = null): \Generator
    {
        self::assertBatchSize($batchSize);
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        $language ??= $this->languages->detect(LineReader::read($filePath));
        $this->assertSupported($language);

        return $this->parsedBatches($this->streamLines(LineReader::read($filePath), $language), $batchSize);
    }

    /**
     * Lo que hace inBatches(), con el tipo escrito: PHPStan junta las dos formas de ParsedEntry al inferir la
     * plantilla de inBatches() y pierde 'natural' y 'juridical'.
     *
     * @param \Generator<int, ParsedEntry> $entries
     * @return \Generator<int, list<ParsedEntry>>
     */
    private function parsedBatches(\Generator $entries, int $batchSize): \Generator
    {
        $batch = [];
        foreach ($entries as $entry) {
            $batch[] = $entry;
            if (count($batch) >= $batchSize) {
                yield $batch;
                $batch = [];
            }
        }

        if ($batch !== []) {
            yield $batch;
        }
    }

    /**
     * Parse phone directory content and extract entries
     *
     * @param string $content The raw directory content to parse
     * @param string|null $language Language code (es, en, fr, pt, de, it). Auto-detected if null.
     * @return list<ParsedEntry> Parsed entries, each with 'type' => 'natural'|'juridical' and its 'entity'
     * @throws \InvalidArgumentException If language is unsupported
     */
    public function parseContent(string $content, ?string $language = null): array
    {
        $language ??= $this->languages->detect([$content]);

        return $this->parseLines(explode("\n", $content), $language);
    }

    /**
     * @param iterable<string> $lines
     * @return list<ParsedEntry>
     */
    private function parseLines(iterable $lines, string $language): array
    {
        $this->assertSupported($language);

        $all = [];
        foreach ($this->streamLines($lines, $language) as $entry) {
            $all[] = $entry;
        }

        return $this->entries = $all;
    }

    private function assertSupported(string $language): void
    {
        if (!in_array($language, self::SUPPORTED_LANGUAGES, true)) {
            throw new InvalidLanguageException("Unsupported language: {$language}. Supported languages: " . implode(', ', self::SUPPORTED_LANGUAGES));
        }
    }
}
