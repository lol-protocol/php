# Document Formats Database

Paper, document, book and screen sizes, organized by country and by type, as
plain CSV files. Includes production specs (binding, folding, color spaces,
accessibility), a SQL schema, a REST API reference, a browser demo and a
JavaScript library whose interface strings come in 30 languages (all
of them complete, none yet reviewed by a native speaker).

## Folder structure

```
document-formats/
├── countries/     Static data: formats grouped by country or region
├── formats/       Static data: formats grouped by document type
├── devices/       Static data: screen sizes and resolutions
├── specs/         Static data: standards, production and accessibility specs
├── src/           The library, one module per class or concern (see "From JavaScript")
├── app/           The demo (index.html, demo.css, tabs.js, url-state.js, demo.js and its parts in demo/),
│                  translations/, and document-formats.js, the library built from src/ (generated: edit src/)
├── despliegue/    desplegar-vps.sh: copies the demo to a web folder
├── tools/         Scripts: build_library.js (src/ → app/document-formats.js), import_database.php
│                  (CSV → SQL) and generate_api_examples.js (CSV rows → api_reference.json)
├── docs/          Tutorials, frontend guide, localization guide, data quality
├── tests/         Node tests (library, CSV data), the database check and a Chromium test of the demo
├── database_schema.sql
├── api_reference.json
├── CHANGELOG.md   What changed, newest first
└── manifiesto.tsv One row per file: what it does, language, lines, quality, flags (see "The files")
```

File names use mixed case (`Tutorials.md`, `Localization.md`), except the
standard convention names the rest of the repo also uses as-is (`README.md`,
`LICENSE`, `CHANGELOG.md`, and the short guides in Spanish `00-LEEME.md`,
`00-CONTEXTO_IA.md` and `02-PENDIENTES.md`). This has flipped back and forth across a few
PRs — it's a deliberate choice, not an oversight, so please keep it this way.

## Documentation

Which guide to open:

| Guide | Read it to |
|---|---|
| This README | Know what the folders hold, load the data from JavaScript or SQL, run the demo and the tests |
| `manifiesto.tsv` | Look up any file: what it does, its language and version, its size, its quality and what covers it |
| `docs/Tutorials.md` | Build something small step by step: a format selector, a comparison tool, a PHP endpoint, Python analysis |
| `docs/frontend_implementation_guide.md` | Reuse ready-made HTML and JavaScript components and the UI patterns around them |
| `docs/DataQuality.md` | See what checks each CSV file and what nothing checks yet |
| `docs/Localization.md` | Translate the interface, add a language, use `LocalizationManager` |
| `api_reference.json` | See the REST endpoints the database would serve (the examples are generated from the CSV files) |

## The files

`manifiesto.tsv` lists every file of the module, one row each, with columns separated by tabs (any
spreadsheet opens it). It replaces the per-file tables this README used to carry. By folder:

- `countries/`: the formats of each country or region, plus `countries_200_complete.csv` (primary format,
  measurement system, region, language and currency of 226 countries and territories) and
  `country_compatibility_guide.csv`.
- `formats/`: formats by kind of document (books and their margins, legal documents, stationery, labels,
  photo prints, specialty papers) and `all_formats_master.csv`, a representative sample with `format_id` and `type`.
- `devices/`: monitors, phones, tablets, e-readers, pixel density and video resolutions.
- `specs/`: standards, production and accessibility specs, and the paper type catalog with its translations.
- `app/`, `docs/`, `tests/` and the files in the folder itself: the library, the demo, the guides, the tests and the tools.

In the phone, tablet and e-reader files `width_inches` and `height_inches` are
the size of the whole device (its body; for a foldable, unfolded), in the same
orientation as the resolution. In `monitors.csv` they are the size of the
screen itself. The figures follow the makers' published specifications (some
come from retailer spec sheets); `release_year` and `refresh_hz` were not
re-checked. The tests check that `ppi`, `aspect_ratio` and the sizes agree
with the resolution and the screen size.

Columns of `manifiesto.tsv` (the same for every folder of the repository):

| Column | What it holds |
|---|---|
| `archivo` | Path from this folder |
| `descripcion` | What the file contains or does (written by hand; the script keeps it) |
| `lineas`, `lineas_codigo` | Lines of the file, and lines that are neither blank nor only a comment |
| `lenguaje`, `version` | The language, and the version the folder declares in `composer.json` or `package.json` (this folder declares none: Node 22 is in `.nvmrc`, PHP 8.3 and MySQL 8.0 / MariaDB 10.11 in the CI workflow) |
| `calidad` | A 0 to 100 score for code files only (data and documents have none), by the formula in `.github/scripts/manifiesto/calidad.py` |
| `comentarios`, `datos_en_duro`, `emojis` | Whether the file has comments, hard-coded data, or emojis |
| `pruebas` | Whether a test names the file |
| `marcas` | Emojis that explain the score: 💬 comments, 🗃️ hard-coded data, 🧪 covered by a test, 📏 outside 30 to 100 lines of code, 🔣 emojis, ⚠️ syntax error, 📄 data or document |

Everything but `descripcion` is measured by `python3 .github/scripts/manifiesto.py document-formats` (run it from
the root of the repository); `--comprobar` fails if the file is out of date. It is not part of the CI, because
any change to a file changes a number. A new file only needs its row: run the script and write its description.
The score is a rule of thumb about size, comments and tests, not a judgement of the data: for that, the README
says what each data file was checked against (see "Tests").

## Columns

Every format catalog (the files under `countries/` and `formats/` with sizes, plus `specs/iso_216_series.csv`) has these columns:

- `format_name` — e.g. "A4", "Letter", "Oficio"
- `width_mm`, `height_mm`, `width_inches`, `height_inches`
- `aspect_ratio` — e.g. "1:1.414" for the A series
- `country` — country or region, or "International"
- `category` — Standard, Envelope, Card, Book, Legal, Brochure…
- `description`, `common_use` (empty in `specs/iso_216_series.csv`, whose
  `description` says what each size is for)

`all_formats_master.csv` adds `format_id` and `type` (Paper, Card, Book,
Document, Envelope…); every one of its rows is a copy of a row in another
file. Files are UTF-8; any value containing a comma is wrapped in double
quotes.

### The equivalence matrix

Each row of `specs/format_equivalence_matrix.csv` pairs two formats from the
catalogs above:

- `similarity_percent` — how alike the two sheet sizes are, 0–100: the
  average percentage difference of their short sides and of their long
  sides, ignoring orientation. It's the same number `FormatConverter`
  computes, so Ledger and Tabloid score 100 and A4 → A5 scores 71.
- `can_rotate` — one is portrait and the other landscape.
- `can_fold` — folding the source (in half, or in thirds for a DL envelope)
  gives the target.
- `can_trim` — the source is larger on both sides, so it can be cut down to
  the target. It is `No` when the source is an envelope that holds the
  target (C4 → A4), which is `Contains` instead.
- `compatibility_level` — `Contains` (an envelope that holds the target),
  `Folded`, `Direct` (95% or more), `Similar` (85–94%) or `Different`.

### Paper types

`specs/paper_types.csv` is a separate catalog of named paper stock — not a
sheet size, so it's not in `FORMAT_CATALOG_FILES` and doesn't get a region.
Any of the ~300 formats can in principle be printed on any of its 50 rows;
the demo's "Paper Types" tab lets you pick a format and see it listed
against every paper type. Columns: `type_name` (Spanish, including regional
terms like "Papel roneo" and "Papel chambril" that aren't used everywhere
Spanish is spoken), `type_name_en`, `category`, `color`, `texture`,
`finish`, `weight_gsm_range`, `common_use`, `notes`. Weight ranges are
typical, not a spec any mill is bound to — paper names and grammages vary
by manufacturer and region more than ISO sheet sizes do.

`finish` holds one term of `finish_types.csv`; what makes a particular
paper special ("coated one side", "with watermark") goes in `notes`. The
`finish_type` of `technical_specifications.csv` and
`product_specifications.csv` uses the same terms, and `A/B` means either
(`Matte/Glossy`). `paper_weight_standards.csv` converts between gsm and the
US basis weights: the pound column that names the row ("20 lb Bond") is the
nominal figure, the other two are computed from the gsm (bond 17×22", text
25×38", cover 20×26"). A test checks all of this, so a new paper type
can't use a finish that isn't in the list.

`specs/paper_type_translations.csv` adds the same 50 names in the other 28
languages the demo's `app/translations/` covers (one column per language
code, joined on `type_name`). The demo reads it to show each paper type
in the language chosen in its selector (see "Demo" below); it isn't in the
database. Unlike the sheet-size
names, which are real international/national standards, most of these
paper names are translated by machine, not by a native speaker of each
language, and two (`Papel roneo`, `Papel chambril`) are Latin American
trade terms with no standard equivalent abroad, so those two columns carry
a loanword plus a short gloss instead of a false "foreign" name. Treat
this file the same way as the machine-translated taglines in
`app/translations/`: useful as a starting point, not as a verified
translation.

## Using the data

### Straight from the CSV files

```bash
# All USA formats
grep "USA" countries/usa_formats.csv

# ISO formats close to A4
awk -F',' '$2>200 && $2<220 && $3>270 && $3<310' specs/iso_216_series.csv
```

```python
import pandas as pd

formats = pd.read_csv('formats/all_formats_master.csv')
books = formats[formats['type'] == 'Book']
near_a4 = formats[formats['height_mm'].between(277, 317)]
```

### From JavaScript

`app/document-formats.js` (built from the modules of `src/`: `csv.js`, `loader.js`, `searcher.js`, `converter.js`, `localization.js`…; edit those and run `node tools/build_library.js`) has loaders and helpers for every file: `FormatLoader`,
`FormatSearcher`, `FormatConverter` (similarity between two formats),
`FormatValidator`, `FormatStatistics` (counts by category and country),
`FormatBatchProcessor` (filters formats and exports them as CSV, HTML or
JSON), `DocumentGenerator` (HTML and print CSS for a given page size),
`ScreenDeviceManager`, `BookMarginManager`, `SpecificationManager` and
`LocalizationManager`. Their default paths assume
the page is served from `app/`.

```javascript
const loader = new FormatLoader('../formats/all_formats_master.csv');
await loader.load();

const converter = new FormatConverter(loader.formats);
converter.findEquivalents('A4', 90);
```

`DocumentFormats.load()` does the wiring in one call: it loads every catalog and
returns an object with `formats`, `searcher`, `converter`, `generator`, `validator`,
`statistics`, `batch`, `specs`, `margins` and `devices` already connected
(`DocumentFormats.load({only: ['specs']})` skips what you don't need).

```javascript
const docs = await DocumentFormats.load();
docs.converter.convert('Letter', 'A4');
docs.specs.getPaperType('Papel bond');
```

Conventions the classes follow:

- **One thing that isn't there is `null`** (`getMargins`, `getDevice`, `getPaperType`, `convert`);
  **a list with nothing in it is `[]`**.
- **`DocumentGenerator` throws `UnknownFormatError`** for a format that isn't in the catalog; its
  `suggestions` holds the three closest names (`A44` suggests `A4`). `FormatValidator.validateForPrinting`
  reports the same suggestions in its result instead of throwing.
- **A file that can't be read** (404, server error) is reported with its path and status, not read as rows.
- **Margins and print limits follow the data when it is loaded.** `DocumentFormats.load()` gives the generator
  `formats/book_margins.csv` (`getRecommendedMargins('Trade Paperback')` uses its row) and the validator
  `specs/technical_specifications.csv` (`validateForPrinting` judges a format by its own `recommended_dpi`:
  the low end is the recommended DPI and half of it the minimum). Without them, the general 20 mm margins and
  300/150 DPI apply.
- **Sizes are compared with the sheet turned or not**: `convert()` / `compare()` report no difference between
  Ledger and Tabloid (`rotated: true`), and `validateDimensions(297, 210)` finds A4. Its units are `mm`, `cm`
  and `in` / `inch` / `inches`; any other unit is reported (`isValid: false` and a message), not taken for mm.
- **`findEquivalents()` lists a sheet once** (the same name and size from many countries is one entry, with the
  first country that lists it) and looks a name up for each size it has.
- **`generatePrintCSS()` and `generateHTML()` use the recommended margins** in the `@page` rule, and the print body
  takes the printable area left inside them.
- **`search()` ignores the punctuation around a word** (`(Letter)`, `Letter,`) and breaks ties
  by exact name first, then alphabetically, so the order doesn't depend on the CSV files.
- **Rows from `SpecificationManager` are frozen**: they are shared by every caller.
- **Units**: `MM_PER_INCH`, `mmToInches()` and `inchesToMm()` are the one place for the factor;
  reports keep their fixed decimals as text (`"21.0"`), through `fixed()`.

See `docs/Tutorials.md` for step-by-step examples and
`docs/frontend_implementation_guide.md` for UI patterns.

### As a database

`database_schema.sql` defines 16 MySQL/MariaDB tables and four views
(`v_formats_detailed`, `v_formats_by_measurement`, `v_format_equivalents`,
`v_products_with_paper`, which pairs each product with its usual paper stock).
`tools/import_database.php` creates them and loads the CSV files:

```bash
export DB_DSN='mysql:host=127.0.0.1;dbname=formats;charset=utf8mb4' DB_USER=... DB_PASSWORD=...
php document-formats/tools/import_database.php --create-schema   # on an empty database
php document-formats/tools/import_database.php                   # later: reloads the data
```

It fills countries (plus two regions, International `XI` and Europe `XE`,
since every format needs a country), categories, `document_formats`, the
conversions from the equivalence matrix, technical specifications, book
margins, per-country compatibility and standard references. It also fills
the tables that have no format or country behind them: `paper_types`,
`finish_types`, `paper_weight_standards` and `product_specifications`
(which points at `paper_types` when a product has a usual paper). Book
margin rows that name a genre ("Poetry") instead of a format are skipped
and listed. The `format_suppliers`, `format_prices` and `format_variants`
tables are reserved: no CSV feeds them, so they stay empty on purpose.
Tested on MySQL 8.0 and MariaDB 10.11 (the CI imports into both).

```sql
SELECT df1.format_name AS from_fmt, df2.format_name AS to_fmt, fc.equivalence_percentage
FROM format_conversions fc
JOIN document_formats df1 ON fc.from_format_id = df1.format_id
JOIN document_formats df2 ON fc.to_format_id = df2.format_id
WHERE df1.format_name = 'Letter';
```

`api_reference.json` describes a REST API over that schema (`/formats`,
`/formats/search`, `/formats/{id}/conversions`, `/countries/{code}/formats`,
`/formats/by-dimensions`, `/paper-weights`…). It is a specification; no
server is included.

## Demo

The demo reads the CSV files, so it needs to be served over HTTP (browsers
block a page opened from disk from reading other local files):

```bash
cd document-formats
python3 -m http.server
# then open http://localhost:8000/app/
```

It loads every catalog listed in `FORMAT_CATALOG_FILES` (about 300 formats)
and offers a browser with search and country/category filters, a
comparison table, a converter that shows how similar two sizes are, and a
Paper Types tab (the 50 rows of `specs/paper_types.csv`) that can combine
a chosen size with every paper type at once.

The language selector in the corner of the page offers the 30 languages of
`app/translations/` and starts in the browser's language when the demo has
it; the choice is remembered. It changes the tabs, labels, filters, card
and table captions and messages, the `lang` and text direction of the page
(Arabic reads right to left), and the name of every paper type, which comes
from `specs/paper_type_translations.csv`. What stays in English is data
(colors, textures, categories, notes, country names); those texts are marked `lang="en"`, and the names of the paper
types carry the language they are shown in.

All 30 languages have every UI string. English and Spanish were written
first, then German, French, Japanese and Chinese, and finally the other 24;
none of them has been reviewed by a native speaker yet. If a language ever
leaves a string empty, the page shows English there, marked `lang="en"` so a
screen reader doesn't read it with the wrong voice (the strings written in
the HTML, the captions of the cards JavaScript draws, and the count announced
when you filter). See `docs/Localization.md`.

Numbers follow the language of the page (`8,27"` in German, `8.27"` in English; Latin digits in every
language, with no thousands separator), the unit too (`мм` in Russian, `مم` in Arabic), and so do the
country names, which come from `Intl.DisplayNames` and the ISO code of each country. Counts use the
plural forms of each language («1 format found», and six forms in Arabic; see `docs/Localization.md`).
In a right-to-left page the converter's arrow points left. A few names mean two sizes in two countries
(Half Letter is 139.7×215.9 mm in the USA and 140×216 mm in the international list): the size lists show
them as «Half Letter (USA)» and «Half Letter (International)», and the converter compares the rows,
not the names (`formatChoices()`, `FormatConverter.compare()` and `closestTo()`).

The search boxes ignore case and Latin accents (`termico` finds «Papel térmico»), and the one on
the Browser tab looks in the name, description, use, country, category and region of each format,
in English and in the words the page shows (`Vereinigte Staaten`, `Umschlag`).
The category and region filters show their words in the language of the page, in that language's
alphabetical order (`regions.*` and `categories.*` in the translation files; the option's value
stays the CSV's word). The **Sort by** menu orders the cards by name, width, height or area, smallest
first, and **Reverse order** turns any of them round (largest first, Z to A); ties keep the catalog
order, and both choices go into the address like the filters. The category filter of the Paper Types
tab is translated the same way (`paperCategories.*`).

The comparison table shows at most 100 rows and says so («Showing 100 of 213 matching formats»)
when more formats match. Choosing a format in the converter lists the five formats closest to it in
size; picking one makes it the target.

The address keeps what you are looking at, so you can share it:
`app/index.html#tab=converter&from=A4&to=Letter`. It holds the tab, the
language (unless English), the search boxes and the filters (`url-state.js`
lists the keys). The **Download CSV** button saves the formats on screen, with
the same columns as the catalogs plus `region`, in UTF-8 with a byte order mark so a
spreadsheet reads accents correctly.

The page keeps its styles in `app/demo.css` and its script in `app/demo.js`, which starts the
page, and `app/demo/`, with one file per tab or concern. They are classic scripts that share one scope, so
`index.html` loads them in order. `index.html` has no
inline `<style>`, `<script>`, `style` attribute or event handler, so it can be served with a content
security policy that forbids them (`tests/demo.test.js` checks it).

Printing the page prints the results only (no tabs, filters or language picker).

The page follows the WAI-ARIA tabs pattern (arrow keys, Home and End move
between tabs; in a right-to-left language the arrows are reversed), every
field has a label, the page has `header`, `main` and `footer`, and the result
count is announced when you filter. Colors meet WCAG AA contrast in light
and dark mode, and animations stop under `prefers-reduced-motion`. It was
checked with `axe-core` in Chromium on all five tabs, in light and dark mode
and in six languages, with no violations; `tests/demo.test.js` guards the
parts that can be checked without a browser (labels, tabs, translation keys);
`tests/tabs.test.js` covers the tab keys (`tabs.js`) and the address state.

## Tests

```bash
node --test 'document-formats/tests/*.test.js'
```

Run from the repository root with Node 22 (`document-formats/.nvmrc`); CI runs the same command, and
also imports everything into MySQL 8.0 and MariaDB 10.11 and checks it with
`tests/database_check.php`, and runs the Chromium test of the demo (below). The Node tests cover
the CSV parser, HTML escaping, the loaders and converters in `document-formats.js`,
and checks every CSV file for rows with the wrong number of fields (usually
an unquoted comma), duplicate entries, and mm/inch values that disagree.

Two more tests keep the pieces in step:

- `tests/coherence.test.js` checks that the importer reads every column of every CSV it loads
  (the ones it leaves out are listed with a reason), that its `INSERT`s only name columns of
  `database_schema.sql`, and that the examples in `api_reference.json` equal their CSV rows.
  If a CSV changes, run `node tools/generate_api_examples.js` to refresh them. It also checks that the
  primary format of each country in `country_compatibility_guide.csv` is a catalog format name
  (otherwise the importer left it empty) and that the tagline of every language gives the
  number of countries in `countries_200_complete.csv`. It also checks that `manifiesto.tsv` has a row for every
  file of the module.
- `tests/docs.test.js` checks that every JavaScript example in this README and in `docs/` is valid
  JavaScript and only calls methods the library has. It doesn't run them.

The Node tests have no browser, so one more test opens the demo in Chromium:
`tests/pruebas_navegador.py` loads the page in each of the 30 languages (`lang`, `dir`, no empty or
untranslated text, no errors in the console), tries **Copy link**, searches with translated words
(`umschlag`, `vereinigte staaten`, `mexico`), checks the converter's arrow in Arabic and the two
Half Letter sheets, and that no tab overflows at 320 px. It needs Python 3.13 with
`pip install playwright==1.55.0` (no browser download) and a Chromium, given in the `CHROMIUM`
variable or found on the path: `python3 document-formats/tests/pruebas_navegador.py`. CI runs it in
its own job.

Ubuntu 24.04 does not let `pip` install into the system Python, so use a virtual environment (from the root of the
repository):

```bash
sudo apt install python3-venv
python3 -m venv ~/venv-document-formats
~/venv-document-formats/bin/pip install playwright==1.55.0
~/venv-document-formats/bin/python document-formats/tests/pruebas_navegador.py
```

## Notes on the standards

- **ISO 216** (A and B series; the C series for envelopes is ISO 269) is used in most countries. A4 is 210×297 mm;
  every A size has a 1:√2 aspect ratio, so halving one gives the next.
- **USA** uses Letter (8.5×11") and Legal (8.5×14"); envelopes are numbered
  (#10, #6¾…).
- **Japan's JIS B series** differs slightly from ISO B: JIS B5 is 182×257 mm,
  ISO B5 is 176×250 mm.
- **China** uses ISO sizes alongside the traditional 8K, 16K and 32K.
- **Mexico** mixes ISO with Carta (Letter) and Oficio (216×340 mm, shorter
  than US Legal), common for legal documents.

1 inch = 25.4 mm.

## Changing the library

The code is in `src/`, one module per class or concern, and `app/document-formats.js` is built from them (the page
loads that one file, as before). After editing a module, run `node tools/build_library.js`; a test fails if the built
file is out of date. The modules share one scope, in the order of `MODULES` in `tools/build_library.js`: a module may
use at load time only what an earlier one defines. Add a module to that list and to `src/exports.js` (what Node's
`require` returns) when it holds something new.

## Adding formats

Follow the column layout of the file you're adding to, give both mm and
inches, and set `country`, `category`, `description` and `common_use`. If the
format is representative, add it to `formats/all_formats_master.csv` too. The
tests will flag mm/inch mismatches and duplicate names. A new file needs its row in
`manifiesto.tsv`: run `python3 .github/scripts/manifiesto.py document-formats` from the root of the repository
and write its description.
