<?php

namespace PhoneDirectory\Parser;

final class LineReader
{
    /**
     * Fail now, when the parse is asked for, rather than when the first line is read.
     *
     * @throws \RuntimeException If the file does not exist or is not readable
     */
    public static function assertReadable(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        if (!is_readable($filePath)) {
            throw new \RuntimeException("File is not readable: {$filePath}");
        }
    }

    /**
     * Yield a file's lines one at a time so memory stays flat regardless of file size.
     *
     * @return \Generator<int, string>
     */
    public static function read(string $filePath): \Generator
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException("Could not read file: {$filePath}");
        }

        try {
            while (($line = fgets($handle)) !== false) {
                yield $line;
            }
        } finally {
            fclose($handle);
        }
    }
}
