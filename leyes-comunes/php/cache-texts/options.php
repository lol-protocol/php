<?php
declare(strict_types=1);

// Command line options and the usage text (taken from the script's doc comment).

function usage(string $message = ''): never
{
    if ($message !== '') {
        fwrite(STDERR, "Error: $message\n\n");
    }
    $doc = file(SCRIPT_FILE, FILE_IGNORE_NEW_LINES) ?: [];
    foreach (array_slice($doc, 5) as $line) {
        if (trim($line) === '*/') {
            break;
        }
        fwrite(STDERR, preg_replace('#^ \* ?#', '', $line) . "\n");
    }
    exit($message === '' ? 0 : 2);
}

/** @return array{only: list<string>, dryRun: bool, force: bool, format: string, maxKb: int, delay: float, timeout: int, convert: bool, allowPrivate: bool, fieldSources: bool, browser: bool} */
function parseOptions(array $argv): array
{
    $options = ['only' => [], 'dryRun' => false, 'force' => false, 'format' => 'md', 'maxKb' => 400, 'delay' => 1.0, 'timeout' => 20, 'convert' => false, 'allowPrivate' => false, 'fieldSources' => false, 'browser' => false];
    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--help' || $arg === '-h') {
            usage();
        } elseif ($arg === '--dry-run') {
            $options['dryRun'] = true;
        } elseif ($arg === '--force') {
            $options['force'] = true;
        } elseif ($arg === '--convert') {
            $options['convert'] = true;
        } elseif ($arg === '--browser') {
            $options['browser'] = true;
        } elseif ($arg === '--field-sources') {
            $options['fieldSources'] = true;
        } elseif ($arg === '--allow-private-hosts') {
            $options['allowPrivate'] = true;
        } elseif (preg_match('/^--only=(.+)$/', $arg, $m)) {
            $options['only'] = array_values(array_filter(array_map('strtolower', array_map('trim', explode(',', $m[1])))));
            foreach ($options['only'] as $tld) {
                if (!preg_match('/^[a-z]{2}$/', $tld)) {
                    usage("--only expects 2-letter folders, got \"$tld\"");
                }
            }
        } elseif (preg_match('/^--format=(md|txt)$/', $arg, $m)) {
            $options['format'] = $m[1];
        } elseif (preg_match('/^--max-kb=(\d{1,5})$/', $arg, $m)) {
            $options['maxKb'] = max(10, (int) $m[1]);
        } elseif (preg_match('/^--delay=(\d+(?:\.\d+)?)$/', $arg, $m)) {
            $options['delay'] = (float) $m[1];
        } elseif (preg_match('/^--timeout=(\d{1,3})$/', $arg, $m)) {
            $options['timeout'] = max(1, (int) $m[1]);
        } else {
            usage("unknown option $arg");
        }
    }
    return $options;
}
