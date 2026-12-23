<?php

namespace PhoneDirectory\Parser;

/**
 * Lo que comparten los dos parsers para entregar las entradas por lotes: la comprobación del tamaño y el
 * corte del flujo de entradas en lotes de ese tamaño. Cada parser dice su tipo de entrada con `@use`.
 *
 * @template TEntry
 */
trait BatchedEntries
{
    /** @throws \InvalidArgumentException If $batchSize is below 1 */
    private static function assertBatchSize(int $batchSize): void
    {
        if ($batchSize < 1) {
            throw new \InvalidArgumentException("The batch size must be at least 1, not {$batchSize}");
        }
    }

    /**
     * @param iterable<TEntry> $entries
     * @return \Generator<int, list<TEntry>> Batches of up to $batchSize entries, in order
     */
    private static function inBatches(iterable $entries, int $batchSize): \Generator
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
}
