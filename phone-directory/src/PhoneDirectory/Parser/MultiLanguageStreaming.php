<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Utf8;
use PhoneDirectory\Entity\PersonName;

/**
 * Leer las líneas y entregar cada entrada en cuanto su registro está completo, para MultiLanguagePhoneDirectoryParser:
 * registros de una sola línea, bloques de varias, y lo que se guarda o se descarta de cada uno.
 *
 * @phpstan-import-type RawEntry from MultiLanguagePhoneDirectoryParser
 * @phpstan-import-type ParsedEntry from MultiLanguagePhoneDirectoryParser
 */
trait MultiLanguageStreaming
{
    /**
     * Reads the lines and yields each entry as soon as its record is complete.
     *
     * @param iterable<string> $lines
     * @return \Generator<int, ParsedEntry>
     */
    private function streamLines(iterable $lines, string $language): \Generator
    {
        $this->entries = [];
        $this->parseErrors = [];

        $this->assertSupported($language);

        $this->detectedLanguage = $language;
        $phoneRegex = PhonePattern::regexFor($language);

        $blocks = LineBlocks::split(
            $lines,
            LineBlocks::isSeparator(...),
            function (string $line) use ($language): ?array {
                $single = $this->singleLineRecord($line, $language);
                return $single === null ? null : [
                    'name' => $single['name'], 'phone' => $single['phone'], 'street' => $single['street'],
                    'type' => $this->businessTypes->ofName($single['name'], $language),
                ];
            }
        );
        foreach ($blocks as $block) {
            if (isset($block['single'])) {
                $entry = $this->finalizeEntry($block['single'], $block['line'], $language);
                if ($entry !== null) {
                    yield $entry;
                }
            } else {
                yield from $this->blockEntries($block['block'], $block['start'], $language, $phoneRegex);
            }
        }
    }

    /**
     * The record a line holds on its own, or null when it is only one field of a multi-line block.
     *
     * @return array{name: string, phone: string|null, street: string}|null
     */
    private function singleLineRecord(string $trimmed, string $language): ?array
    {
        // Most historical directories print one full record per line rather than one field per
        // line; this is tried before falling back to the original multi-line block assumption.
        // Invalid UTF-8 would crash the splitter's /u regex; such lines fall through to the block
        // path, where finalizeEntry() reports the record as a parse error.
        if (!Utf8::valid($trimmed)) {
            return null;
        }

        return SingleLineEntrySplitter::split(
            $trimmed,
            // Only a street word, as PhoneDirectoryParser does: the number-first fallback alone would
            // turn "Restaurante 3 Hermanos" or "Apt 4 Building 7" into a record of their own.
            fn($street) => StreetRules::hasStreetWord($street, $language),
            PersonName::LANGUAGE_SURNAME_COUNT[$language] ?? 1,
            $language,
            in_array($language, StreetRules::NUMBER_LAST_LANGUAGES, true) ? fn($beforeNumber) => StreetRules::streetWordOffset($beforeNumber, $language) : null
        );
    }

    /**
     * @param list<string> $lines
     * @return \Generator<int, ParsedEntry>
     */
    private function blockEntries(array $lines, int $startLine, string $language, string $phoneRegex): \Generator
    {
        $records = BlockReader::read($lines, fn($line) => LineFacts::of($line, $language, $phoneRegex));
        foreach ($records as $record) {
            // Only the name and the notes can say it is a business: "12 Bank Street" or "Calle del Banco 4"
            // say where someone lives, not what they are.
            $type = $record['name'] !== null ? $this->businessTypes->ofName($record['name'], $language) : null;
            foreach ($record['notes'] as $note) {
                $type ??= $this->businessTypes->extract($note, $language);
            }

            $entry = $this->finalizeEntry(
                ['name' => $record['name'], 'phone' => $record['phone'], 'street' => $record['street'], 'type' => $type],
                $startLine + $record['offset'],
                $language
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
     * @return ParsedEntry|null
     */
    private function finalizeEntry(array $data, int $startLine, string $language): ?array
    {
        $result = $this->records->finalize($data, $startLine, $language);
        if (isset($result['entry'])) {
            return $result['entry'];
        }

        $this->parseErrors[] = $result['error'];

        return null;
    }
}
