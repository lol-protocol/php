# Changelog

What changed in `document-formats/`, newest first. Each entry names the pull request that
carries the details. Dates are those of the merge.

## Unreleased

- Fix: the examples in the guides work as written: the PHP endpoint passes `escape` to `fgetcsv()` (deprecated without
  it since PHP 8.4), the frontend guide reads the CSV with `fetchCSV()` and creates its selector, its country values
  match the data, the recommender names existing formats and the translation example builds two-word keys.
- Added: `despliegue/desplegar-vps.sh` copies the demo to a web folder (it only simulates unless given `--aplicar`).
- Fix: in the demo, a browser set to Norwegian (`nb`, `nn`) starts in Norwegian instead of English, and the Compare tab
  also splits names on `，`, `、` and `،`. In the library, `SpecificationManager` no longer keeps the "not found" of a
  question asked before the specifications loaded.
- Fix: the paper of seven countries follows Unicode CLDR 49: Chile, Costa Rica, El Salvador, Guatemala, Nicaragua and
  Panama use Carta (they said A4), and Brazil A4 (it said Carta). Canada and the Philippines are metric, and Bouvet Island
  is not in Oceania. `country_compatibility_guide.csv` said Letter for Australia, Brazil and India, against
  `regional_compatibility.csv`; it says A4 now, and a test keeps the guide and the country table in agreement.
- Added: 29 countries and territories that `countries_200_complete.csv` lacked, among them Serbia, Estonia, Latvia,
  Lithuania, Mongolia and Sierra Leone; it has 226 now. Their paper size, measurement system, currency and language
  come from Unicode CLDR 49. The file keeps its name, since the library, the importer and the docs cite it.
- Fix: in `countries_200_complete.csv`, Qatar had the code of Antarctica (`AQ`) and Sri Lanka the one of Sierra Leone
  (`SL`); they are `QA` and `LK`. Six currencies no longer in use are up to date: Bulgaria and Croatia (`EUR`), El Salvador
  (`USD`), Curaçao and Sint Maarten (`XCG`) and Zimbabwe (`ZWG`). Importing again corrects the codes of a database
  that was already filled.
- Refactor: `app/demo.js` (791 lines) keeps the start of the page (102), and each tab or concern has its own file in
  `app/demo/`. The comparison table and the converter are classes of their own, no longer part of the Browser tab, and
  the rows of the format and paper cards are drawn by one function. The page looks and works the same.
- Fix: `FormatSearcher` no longer breaks on the word "constructor": its word index was a plain `{}`, where `constructor` is
  the function `Object`, so searching it threw `forEach is not a function` and a catalog row with that word in its text
  made `DocumentFormats.load()` throw. The index has no prototype now. `exportAsCSV()` also quotes a value with a
  carriage return (`\r`), so a reader does not split it into two records. (#1148)
- Refactor: `LocalizationManager` (215 lines) and `DocumentGenerator` (151) are shorter (164 and 129): the language
  list and the saved language moved to `src/language-settings.js`, reading a translation file (fetching it, a key, a
  plural form, `data-translate`) to `src/translation-tree.js`, and the margins of a format to `src/page-margins.js`.
  The classes keep their static members and methods, delegating to those functions, so no call changes. (#914)
- Refactor: the library (1,498 lines in one file) is now 17 modules in `src/`, one per class or concern, and
  `app/document-formats.js` is built from them by `tools/build_library.js`; the page, the docs and `require()` load
  the same file with the same names, and a test fails if the built file is out of date. The `EXAMPLE n` banners that
  named the sections are gone. The importer and `generate_api_examples.js` moved to `tools/`
  (`php document-formats/tools/import_database.php`). No behaviour changes. (#906)
- Fixed: the tutorial's search example read `common_use` from `all_formats_master.csv`, which has `description`
  (the JavaScript one threw on every search, the PHP one printed a warning into its JSON), and the PHP endpoint
  warned about the `action`, `q`, `code` and `name` parameters when missing. Both examples are fixed, the
  parameter `code` is `country` (the file holds "USA", not a code), and two tests now check them: one runs the PHP
  endpoint for every action and fails on any warning, the other checks that an example reading a CSV names only
  columns it has. (#849)
- `docs/DataQuality.md`: what checks each CSV file and what nothing checks yet; a test keeps it complete. (#849)
- Fixed: three example color pairs of `specs/wcag_contrast.csv` fell short of the AA ratio their own row states
  (Success Message 3.11:1, Info Message 3.52:1, String Highlight 4.0:1); they now reach it, and a test computes the
  ratio of every pair. Two rows keep a bad pair on purpose (Disabled State, Graph Line) and the test names them. (#820)
- `manifiesto.tsv` lists every file of the module (what it does, language, lines, quality, comments, hard-coded
  data, tests that name it). It replaces the per-file tables of the README; `.github/scripts/manifiesto.py`
  keeps it. The Safari version of the frontend guide is 14.1+, which `Intl.DisplayNames` needs. (#820)
- Fixed: `parseCSV()` turned a blank line into a record with every field empty (a nameless format in the
  search and lists); the PHP importer already skips it, and now both readers agree. (#773)
- Fixed: `parseCSV()` split a quoted field that holds a line break into two rows (PHP's `fgetcsv()`, used
  by the importer, reads it as one); it now cuts records outside quotes, and a quote opens a field only at
  its start, so `Tablet 10"` is still plain text. (#726)

## 2026-11-15

- Test: `tests/pruebas_navegador.py` opens the demo in Chromium and checks the 30 languages (`lang`, `dir`, no
  empty or untranslated text, no console errors), **Copy link**, searching with translated words, the
  converter's arrow in Arabic and the two Half Letter sheets, and that no tab overflows at 320 px. CI runs it in
  its own job (#559).

## 2026-11-14

- Demo: a **Copy link** button copies the address of the page, which holds the tab, the language, the searches
  and the filters (2 new strings per language, 184 in all). (#508)
- Library: `DocumentFormats.load({basePath})` and `loadFormatCatalogs(files, basePath)` look every file up from
  the address of the `app/` folder, so the library works from a page that isn't served there. (#508)
- `api_reference.json` says in its description that it is only a specification. (#508)

## 2026-11-06

- Fixed: `findEquivalents('A4')` listed "A4 ISO" about 30 times (one per country) and, for a name with two
  sizes, looked up only one of them; it now works on rows like `closestTo()` and lists each sheet once.
  `calculateSimilarity()` and `_calcSimilarity()` are marked `@deprecated` (nothing uses them now). (#389)
- Fixed: `convert()` / `compare()` reported 152.4 mm of difference between Ledger and Tabloid, the same sheet
  turned, next to 100 % alike; the turned sheet is compared in the orientation of the first (`rotated` says so). (#389)
- Fixed: `validateDimensions(297, 210)` did not find A4, and a unit it didn't know (`'in'`, `'inches'`, a typo)
  was taken for millimetres. It ignores orientation, knows `in` / `inches`, and reports an unknown unit. (#389)
- Fixed: the search index kept punctuation on the words (`(letter)`, `letter,`), so searching `letter` missed
  "Carta (Letter)"; the index and the query now strip it. (#389)
- Fixed: `generatePrintCSS()` printed `3.4000000000000004cm` for an A7 and put 2 cm of padding inside a 2 cm page
  margin; both outputs now use `getRecommendedMargins()` and the print body takes the printable area. (#389)
- Fixed: `exportAsHTML()` returned a broken table when nothing matched, and cells could sit under another
  column's header when rows had their keys in a different order. (#389)
- Faster: `translateElement()` applied every descendant once per ancestor (an element five levels deep was
  translated five times on each language change); it now applies each once. (#389)
- Demo: one helper for the `lang="en"` mark, `fillSheetSelect()` built on `fillLabelledSelect()`, and the sheet
  list built once and shared by the Browser and Paper Types tabs. `ScreenDeviceManager`'s unused `devices`
  parameter is marked `@deprecated`. (#389)

## 2026-11-05

- Fixed: the tagline of the 30 languages said "more than 300 countries and territories"; the data has 197,
  and now the tagline says so (a test compares it with `countries_200_complete.csv`). (#363)
- Fixed: Mexico, Brazil and China had no primary format in `country_compatibility`, because the guide
  wrote "Carta/Oficio", "Carta" and "16K" and the catalog calls them "Carta (Letter)", "Letter" and
  "16K (Chinese)". The guide now uses the catalog names, the importer reports a name it cannot find in
  `skipped`, and a test checks all of them. (#363)

## 2026-10-31

- Fixed: picking two languages quickly could leave the page in the first one when its file arrived
  last; `loadLanguage()` now ignores a stale answer. (#323)
- Fixed: `getStats().totalTypes` was always 1, because the catalogs have no type column; the type now
  follows from the category, as in `import_database.php` (a test compares both). (#323)
- Fixed: three names mean two sizes in two countries (Half Letter, Index Card 3x5, Index Card 4x6),
  and the size lists offered one of them at random. `formatChoices()` lists each size, with the
  country, and `FormatConverter.compare()` / `closestTo()` work on rows. (#323)
- i18n: plural forms (`translateCount()`, `key_one`… next to each key; 15 languages add forms),
  numbers and units in the language of the page, country names from `Intl.DisplayNames`, searching
  by the translated words, and the converter's arrow reversed in right-to-left pages. (#323)

## 2026-10-26

- Fixed: with browser storage blocked (some private modes, sandboxed frames, blocked cookies) the demo
  showed nothing, because `LocalizationManager` read `localStorage` without guarding it; and a
  language switch was undone when the choice couldn't be saved. `LocalizationManager.savedLanguage()`
  and `saveLanguage()` now guard both, and the page only stops remembering the choice. (#288)
- Fixed: on a 320 px screen the Paper Types tab was wider than the screen (a long size name in the
  select, then a long category badge). The grids use `minmax(min(…, 100%), …)` / `minmax(0, 1fr)`
  and the card header wraps. (#288)

## 2026-10-25

- Demo: `index.html` keeps no inline CSS or JavaScript (now `app/demo.css` and `app/demo.js`), the
  Paper Types categories are translated (`paperCategories.*`), the comparison says when it cuts the
  list at 100 rows, **Reverse order** next to **Sort by**, and the converter lists the five closest
  formats to the one chosen. 13 new strings per language, 182 in all. (#279)
- `docs/frontend_implementation_guide.md` no longer defines its own `FormatConverter`: it uses the
  library's, and a test stops a guide from redeclaring a library class. (#279)
- Demo: searching ignores case and Latin accents (`normalizeText()`, also used by `FormatSearcher`),
  the Browser tab's search also looks in country, category and region, the category and region
  filters and the card badges are translated (24 new strings per language: `regions.international`,
  17 more `categories.*`, and the sort labels), and a **Sort by** menu (name, width, height, area)
  orders the cards and is kept in the address. 169 strings per language now. (#234)
- The 24 languages that translated only the title, the tabs and the units now have all 145 UI
  strings (Portuguese, Russian, Arabic, Korean, Italian, Dutch, Turkish, Hindi, Thai, Vietnamese,
  Polish, Swedish, Norwegian, Danish, Finnish, Greek, Czech, Hungarian, Romanian, Bulgarian,
  Serbian, Croatian, Slovak, Ukrainian). The tab names and subtitle of those files, which were
  English text, are translated too. None has been reviewed by a native speaker. (#234)
- The name of the downloaded CSV may use any letters, not only ASCII: Chromium saves non-ASCII
  names correctly once the system has a UTF-8 locale (the `download` name seen before came from a
  container without one). Japanese and Chinese now use their own names. (#234)

## 2026-10-22

- Quick wins: the About tab and the footer of the demo are translated (10 new strings, 145
  per language); the page has no inline `style` attributes, a print stylesheet and
  `description` / `color-scheme` meta tags; `LocalizationManager.isRtl()` replaces the lists of
  right-to-left languages; `COUNTRIES_FILE` names the countries file once; statistics of an
  empty catalog are zeros instead of `NaN`; `FormatLoader` no longer writes to the console.
  `.nvmrc` pins Node 22, the version CI uses (#201).

## 2026-10-21

- Demo: `Tabs` class (`app/tabs.js`), state in the address (`app/url-state.js`), a button that
  downloads the formats on screen as CSV, `lang` marks on what JavaScript draws (#190).
- Library: book margins and per-format DPI come from the CSV files, `search()` breaks ties
  deterministically, the `v_products_with_paper` view (#189).
- Standards references verified; MariaDB 10.11 is exercised by CI (#187).

## 2026-10-20

- Importer without repeated loops, API examples generated from the CSV files
  (`generate_api_examples.js`), tests for the code in the documentation (#180).
- Demo accessible (landmarks, tabs pattern, labels, contrast, RTL) and available in 30
  languages, with the paper type names translated (#148).
- Finish vocabulary, standard paper weights, product specifications and coherence tests (#147).

## 2026-10-17 and earlier

- Names of the 50 paper types in 28 more languages (#116).
- Catalog of 50 paper types with color and texture (#99).
- Data corrections and coherence tests for devices, formats and the README (2026-10-14).
