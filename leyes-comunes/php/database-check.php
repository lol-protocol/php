<?php
declare(strict_types=1);

/**
 * Compara la base que llenó import_database.php con el CSV maestro, fila por fila y columna por columna
 * (acentos incluidos), y falla con la primera diferencia que encuentre. Lo comparten privacy-laws/ y
 * copyright-laws/: cada uno tiene `tests/database_check.php`, un envoltorio de dos líneas que define
 * MODULE_DIR (su carpeta) y hace require de este archivo.
 *
 *   php import_database.php --all --yes
 *   php tests/database_check.php          # desde la carpeta del módulo
 *
 * Conexión: DB_HOST, DB_PORT, DB_USER, DB_PASSWORD (las mismas del importador).
 */
require_once __DIR__ . '/csv.php';
require_once __DIR__ . '/database.php';
require __DIR__ . '/database-check/settings.php';
require __DIR__ . '/database-check/read-csv.php';
require __DIR__ . '/database-check/compare-master.php';
require __DIR__ . '/database-check/compare-side.php';

$module = basename(MODULE_DIR);
$settings = checkSettings($module);
$pdo = connectDatabase($settings['db']);
['headers' => $headers, 'expected' => $expected, 'codes' => $codes] = readMasterCsv(MODULE_DIR . '/' . $settings['csv']);

$problems = [];
$fail = function (string $message) use (&$problems) {
    $problems[] = $message;
};

[$lawCount, $parentCount] = compareCounts($pdo, $settings, $expected, $codes, $fail);
compareParents($pdo, $settings, $codes, $fail);
compareLaws($pdo, $settings, $headers, $expected, $fail);
$sources = compareSources($pdo, $settings, $expected, $fail);
$changes = compareChanges($pdo, $settings, $fail);
$translations = compareTranslations($pdo, $settings, $fail);

if ($problems) {
    fwrite(STDERR, count($problems) . " difference(s) between the database and the CSV:\n");
    foreach (array_slice($problems, 0, 15) as $problem) {
        fwrite(STDERR, "  - $problem\n");
    }
    if (count($problems) > 15) {
        fwrite(STDERR, '  … and ' . (count($problems) - 15) . " more\n");
    }
    exit(1);
}
echo "$module: $lawCount laws in $parentCount " . $settings['parent'] . ', every column equal to the CSV; '
    . "$sources field sources, $changes changes and $translations translations match too\n";
