<?php
declare(strict_types=1);

/**
 * Shared engine behind privacy-laws/scripts/cache-texts.php and copyright-laws/scripts/cache-texts.php: caches the
 * text of every law's reference page as Markdown or plain text (never the original HTML). Options and output are
 * documented in each project's script, which is the one that runs; this file is not called on its own.
 *
 * What differs between the two projects is defined by its script before it requires this file:
 *   BUNDLE_KEY   key of the list inside index.json ("countries" or "jurisdictions")
 *   URL_FIELD    column holding the reference URL ("website_url" or "linked_resources")
 *   USER_AGENT   "<project>-text-cache/1.0 (+…)"
 *   UNIT         what one entry is called in messages ("country" or "jurisdiction")
 *   BUILT_DIR    where the build writes index.json
 *   SOURCE_DIR   the hand-edited CSVs (field_sources.csv, source_urls.csv)
 *   CACHE_DIR    where the texts go ({tld}/texts/), not in git
 *                (LAWS_DATA_DIR puts the three in one folder instead)
 *   SCRIPT_FILE  the project's script itself (__FILE__): its docblock is the help text
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

foreach (['BUNDLE_KEY', 'URL_FIELD', 'USER_AGENT', 'UNIT', 'BUILT_DIR', 'SOURCE_DIR', 'CACHE_DIR', 'SCRIPT_FILE'] as $constant) {
    if (!defined($constant)) {
        fwrite(STDERR, "Error: $constant must be defined by the project's scripts/cache-texts.php.\n");
        exit(2);
    }
}

require __DIR__ . '/html-to-text.php';

foreach (['curl', 'dom', 'mbstring', 'intl'] as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR, "Error: the PHP extension \"$extension\" is required (curl, dom, mbstring, intl).\n");
        exit(2);
    }
}

const MAX_DOWNLOAD_BYTES = 5 * 1024 * 1024;
const MIN_TEXT_CHARS = 200;

require_once __DIR__ . '/csv.php';
require __DIR__ . '/cache-texts/folders.php';
require __DIR__ . '/cache-texts/helpers.php';
require __DIR__ . '/cache-texts/options.php';
require __DIR__ . '/cache-texts/fetch-once.php';
require __DIR__ . '/cache-texts/network.php';
require __DIR__ . '/cache-texts/fetch-url.php';
require __DIR__ . '/cache-texts/run-program.php';
require __DIR__ . '/cache-texts/pdf.php';
require __DIR__ . '/cache-texts/browser.php';
require __DIR__ . '/cache-texts/extract.php';
require __DIR__ . '/cache-texts/robots-parse.php';
require __DIR__ . '/cache-texts/robots-fetch.php';
require __DIR__ . '/cache-texts/field-sources.php';
require __DIR__ . '/cache-texts/plan.php';
require __DIR__ . '/cache-texts/page.php';
require __DIR__ . '/cache-texts/may-fetch.php';
require __DIR__ . '/cache-texts/job-result.php';
require __DIR__ . '/cache-texts/job.php';
require __DIR__ . '/cache-texts/publish.php';
require __DIR__ . '/cache-texts/main.php';

exit(main($argv));
