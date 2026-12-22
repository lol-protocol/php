<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Utf8;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Leer las líneas y entregar cada entrada en cuanto su bloque está completo, para PhoneDirectoryParser (el parser de un
 * solo idioma): separa los bloques, los lee con BlockReader y guarda o descarta cada registro.
 *
 * @phpstan-import-type RawEntry from PhoneDirectoryParser
 * @phpstan-import-type ParseError from PhoneDirectoryParser
 */
trait SingleLanguageStreaming
{
    /**
     * Reads the lines and yields each entry as soon as its record is complete.
     *
     * @param iterable<string> $lines
     * @return \Generator<int, PhoneDirectoryEntry>
     */
    private function streamLines(iterable $lines): \Generator
    {
        $blocks = LineBlocks::split(
            $lines,
            fn (string $line): bool => preg_match($this->getPatterns()['line_separator'], $line) === 1,
            // Most historical directories print one full record per line rather than one field per
            // line; try that shape before falling back to the original multi-line block assumption.
            // Invalid UTF-8 would crash the splitter's /u regex; such lines fall through to the block
            // path, where finalizeEntry() reports the record as a parse error.
            fn (string $line): ?array => Utf8::valid($line)
                ? SingleLineEntrySplitter::split($line, fn ($street) => StreetRules::hasStreetWord($street, 'en'), 1)
                : null
        );
        foreach ($blocks as $block) {
            if (isset($block['single'])) {
                $this->finalizeEntry($block['single'], $block['line']);
            } else {
                $this->processBuffer($block['block'], $block['start']);
            }
            yield from $this->entriesSoFar();
        }
    }

    /**
     * The entries finalizeEntry() has produced since the last call, handed over.
     *
     * @return \Generator<int, PhoneDirectoryEntry>
     */
    private function entriesSoFar(): \Generator
    {
        $taken = $this->pending;
        $this->pending = [];

        foreach ($taken as $entry) {
            yield $entry;
        }
    }

    /** @param list<string> $lines */
    private function processBuffer(array $lines, int $startLine): void
    {
        foreach (BlockReader::read($lines, fn($line) => LineFacts::of($line, 'en', $this->getPatterns()['phone_pattern'])) as $record) {
            $this->finalizeEntry(
                ['name' => $record['name'], 'phone' => $record['phone'], 'street' => $record['street']],
                $startLine + $record['offset']
            );
        }
    }

    /** @param RawEntry $data */
    private function finalizeEntry(array $data, int $startLine): void
    {
        // validateEntry() ya rechaza el null; las dos comparaciones le dicen a PHPStan que name y street son texto.
        if (!$this->validateEntry($data) || $data['name'] === null || $data['street'] === null) {
            $this->parseErrors[] = [
                'line' => $startLine,
                'reason' => 'Missing required fields (name and street)',
                'data' => $data,
            ];
            return;
        }

        // Rejected here so one badly-encoded line becomes a parse error instead of aborting a whole batch insert.
        if (!Utf8::allValid($data)) {
            $this->parseErrors[] = [
                'line' => $startLine,
                'reason' => 'Invalid UTF-8 encoding',
                'data' => $data,
            ];
            return;
        }

        try {
            $entry = new PhoneDirectoryEntry(
                fullName: $data['name'],
                countryCode: $this->countryCode,
                street: $data['street'],
                phoneNumber: $data['phone'] ?? null,
                sourceDirectoryId: $this->sourceDirectoryId,
                sourceLine: $startLine
            );
            $this->pending[] = $entry;
        } catch (\Throwable $e) {
            $this->parseErrors[] = [
                'line' => $startLine,
                'reason' => $e->getMessage(),
                'data' => $data,
            ];
        }
    }
}
