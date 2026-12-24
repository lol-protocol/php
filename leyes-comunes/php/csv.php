<?php
declare(strict_types=1);

// Reading the project's CSV files: shared by the importer, the database check and the text cache.

if (!function_exists('stripUtf8Bom')) {
    /** Without the UTF-8 byte-order mark, which would end up in the name of the first column (or hide the first line). */
    function stripUtf8Bom(string $text): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
    }

    /**
     * A CSV file as its header and its rows keyed by it. Blank lines are skipped and short rows are padded.
     * A missing or empty file is no header and no rows.
     *
     * @return array{header: list<string>, rows: list<array<string, string>>}
     */
    function csvReadFile(string $path): array
    {
        $handle = is_file($path) ? fopen($path, 'r') : false;
        $header = $handle ? fgetcsv($handle, null, ',', '"', '') : false;
        if (!is_array($header)) {
            return ['header' => [], 'rows' => []];
        }
        $header[0] = stripUtf8Bom((string) $header[0]);
        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if (count($row) > count($header)) {
                throw new RuntimeException(basename($path) . ': the row "' . implode(',', array_slice($row, 0, 3)) . '…" has more columns than the header');
            }
            if ($row !== [null]) {
                $rows[] = array_combine($header, array_pad($row, count($header), ''));
            }
        }
        fclose($handle);
        return ['header' => $header, 'rows' => $rows];
    }

    /** @return list<array<string, string>> the rows of a CSV file (none when it is missing) */
    function csvReadRows(string $path): array
    {
        return csvReadFile($path)['rows'];
    }

    /** @return array<string, string> source_urls.csv of a folder: source_id => URL (each URL is stored once) */
    function csvReadSourceUrls(string $dir): array
    {
        return array_map('trim', array_column(csvReadRows("$dir/source_urls.csv"), 'url', 'source_id'));
    }
}
