<?php

namespace PhoneDirectory\Parser;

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
        $buffer = [];
        $bufferStart = 0;
        $lineNumber = 0;

        foreach ($lines as $line) {
            $lineNumber++;
            $trimmed = trim($line);

            $patterns = $this->getPatterns();
            if ($trimmed === '' || preg_match($patterns['line_separator'], $trimmed)) {
                if (!empty($buffer)) {
                    $this->processBuffer($buffer, $bufferStart);
                    $buffer = [];
                    yield from $this->entriesSoFar();
                }
                continue;
            }

            // Most historical directories print one full record per line rather than one field per
            // line; try that shape before falling back to the original multi-line block assumption.
            // Invalid UTF-8 would crash the splitter's /u regex; such lines fall through to the block
            // path, where finalizeEntry() reports the record as a parse error.
            $single = mb_check_encoding($trimmed, 'UTF-8')
                ? SingleLineEntrySplitter::split($trimmed, fn($street) => StreetRules::hasStreetWord($street, 'en'), 1)
                : null;
            if ($single !== null) {
                if (!empty($buffer)) {
                    $this->processBuffer($buffer, $bufferStart);
                    $buffer = [];
                }
                $this->finalizeEntry($single, $lineNumber);
                yield from $this->entriesSoFar();
                continue;
            }

            if ($buffer === []) {
                $bufferStart = $lineNumber;
            }
            $buffer[] = $trimmed;
        }

        if (!empty($buffer)) {
            $this->processBuffer($buffer, $bufferStart);
        }

        yield from $this->entriesSoFar();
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
        foreach ($data as $value) {
            if (is_string($value) && !mb_check_encoding($value, 'UTF-8')) {
                $this->parseErrors[] = [
                    'line' => $startLine,
                    'reason' => 'Invalid UTF-8 encoding',
                    'data' => $data,
                ];
                return;
            }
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
