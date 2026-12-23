<?php

namespace PhoneDirectory\Parser;

/**
 * Lo que los dos parsers guardan de lo que leyeron: las entradas, los errores y cómo se piden y se borran.
 * Cada parser dice sus tipos con `@phpstan-use ParseResults<TipoDeEntrada, TipoDeError>`.
 *
 * @template TEntry
 * @template TError
 */
trait ParseResults
{
    /** @var list<TEntry> */
    private array $entries = [];
    /** @var list<TError> */
    private array $parseErrors = [];

    /** @return list<TEntry> */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /** @return list<TError> */
    public function getErrors(): array
    {
        return $this->parseErrors;
    }

    public function getEntriesCount(): int
    {
        return count($this->entries);
    }

    public function getErrorsCount(): int
    {
        return count($this->parseErrors);
    }

    public function reset(): void
    {
        $this->entries = [];
        $this->parseErrors = [];
    }
}
