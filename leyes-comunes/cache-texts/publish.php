<?php
declare(strict_types=1);

// Writing a country's index.json and removing the texts of laws that left the dataset.

/** @param array<string, array<string, mixed>> $entries */
function writeIndexAndPrune(string $dir, string $tld, array $entries): void
{
    $sorted = array_values($entries);
    usort($sorted, static fn(array $a, array $b): int => strcmp($a['slug'], $b['slug']));
    writeAtomic("$dir/index.json", json_encode($sorted, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");

    // A law that left the dataset must not stay downloadable through the API.
    $kept = array_column($sorted, 'file');
    foreach (glob("$dir/*") ?: [] as $path) {
        $name = basename($path);
        if (isCacheFileName($name) && !in_array($name, $kept, true)) {
            @unlink($path);
            echo "[gone] $tld/$name  (no longer in the dataset)\n";
        }
    }
}
