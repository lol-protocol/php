<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Utf8;
use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Leer las líneas y entregar cada entrada en cuanto su bloque está completo, para PhoneDirectoryParser (el parser de un
 * solo idioma): separa los bloques, los lee con BlockReader y guarda o descarta cada registro.
 *
 * @phpstan-import-type RawEntry from PhoneDirectoryParser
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
            LineBlocks::isSeparator(...),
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
                $entry = $this->finalizeEntry($block['single'], $block['line']);
                if ($entry !== null) {
                    yield $entry;
                }
            } else {
                yield from $this->blockEntries($block['block'], $block['start']);
            }
        }
    }

    /**
     * @param list<string> $lines
     * @return \Generator<int, PhoneDirectoryEntry>
     */
    private function blockEntries(array $lines, int $startLine): \Generator
    {
        $phoneRegex = PhonePattern::getValidatedRegex();
        foreach (BlockReader::read($lines, fn($line) => LineFacts::of($line, 'en', $phoneRegex)) as $record) {
            $entry = $this->finalizeEntry(
                ['name' => $record['name'], 'phone' => $record['phone'], 'street' => $record['street']],
                $startLine + $record['offset']
            );
            if ($entry !== null) {
                yield $entry;
            }
        }
    }

    /**
     * The record as an entry; null when it is not one, and then why is in getErrors().
     *
     * @param RawEntry $data
     */
    private function finalizeEntry(array $data, int $startLine): ?PhoneDirectoryEntry
    {
        // validateEntry() ya rechaza el null; las dos comparaciones le dicen a PHPStan que name y street son texto.
        if (!$this->validateEntry($data) || $data['name'] === null || $data['street'] === null) {
            return $this->rejected($data, $startLine, 'Missing required fields (name and street)');
        }

        // Rejected here so one badly-encoded line becomes a parse error instead of aborting a whole batch insert.
        if (!Utf8::allValid($data)) {
            return $this->rejected($data, $startLine, 'Invalid UTF-8 encoding');
        }

        try {
            return new PhoneDirectoryEntry(
                fullName: $data['name'],
                countryCode: $this->countryCode,
                street: $data['street'],
                phoneNumber: $data['phone'],
                sourceDirectoryId: $this->sourceDirectoryId,
                sourceLine: $startLine
            );
        } catch (\Throwable $e) {
            return $this->rejected($data, $startLine, $e->getMessage());
        }
    }

    /** @param RawEntry $data */
    private function rejected(array $data, int $startLine, string $reason): ?PhoneDirectoryEntry
    {
        $this->parseErrors[] = ['line' => $startLine, 'reason' => $reason, 'data' => $data];

        return null;
    }
}
