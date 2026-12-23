<?php

namespace PhoneDirectory\Parser;

use PhoneDirectory\Exception\InvalidEncodingException;

final class LineReader
{
    /** What Windows editors write before the text of a UTF-8 file. */
    private const UTF8_MARK = "\xEF\xBB\xBF";

    private const UTF16_MARKS = ["\xFF\xFE", "\xFE\xFF"];

    /**
     * Fail now, when the parse is asked for, rather than when the first line is read.
     *
     * @throws \RuntimeException If the file does not exist or is not readable
     * @throws InvalidEncodingException If the file is UTF-16 ("Unicode" in the Windows Notepad)
     */
    public static function assertReadable(string $filePath): void
    {
        if (!file_exists($filePath)) {
            throw new \RuntimeException("File not found: {$filePath}");
        }

        if (!is_readable($filePath)) {
            throw new \RuntimeException("File is not readable: {$filePath}");
        }

        if (is_file($filePath) && in_array(file_get_contents($filePath, false, null, 0, 2), self::UTF16_MARKS, true)) {
            throw new InvalidEncodingException("File is UTF-16, save it as UTF-8: {$filePath}");
        }
    }

    /**
     * Yield a file's lines one at a time so memory stays flat regardless of file size. The byte order mark of a UTF-8
     * file is not part of its first line.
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
            $first = true;
            while (($line = fgets($handle)) !== false) {
                yield $first && str_starts_with($line, self::UTF8_MARK) ? substr($line, strlen(self::UTF8_MARK)) : $line;
                $first = false;
            }
        } finally {
            fclose($handle);
        }
    }
}
