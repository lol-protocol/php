// Names of the files, columns and fixed values both modules use.
import { createHash } from "node:crypto";

export const BUNDLE_FILE = "index.json";

export const SCHEMA_VERSION = 1;

// Where a row's data comes from: the original curated list, web research from secondary sources
// (with the researcher's confidence and the date), or a check against the official text.
export const DATA_STATUSES = ["verified", "researched", "curated"];

export const CONFIDENCE_LEVELS = ["high", "medium", "low"];

// A row whose last check is older than this is due for review (a warning, not an error).
export const STALE_AFTER_DAYS = 365;

// Archivos al lado del CSV maestro: field_sources.csv (de dónde sale cada valor) y changes.csv (qué cambió y cuándo).
export const SOURCES_FILE = "field_sources.csv";

// Each reference URL is stored once, in source_urls.csv (`source_id,url`); field_sources.csv points at it with `source_id`.
// The id is the first 10 hex digits of the SHA-1 of the URL, so two people adding sources in parallel never choose the
// same id for different URLs, and a dead link is fixed in one row. In memory a source keeps its `url` (SOURCE_COLUMNS):
// only the two files on disk differ (SOURCE_FILE_COLUMNS), and loadSources()/writeSources() translate between them.
export const SOURCE_URLS_FILE = "source_urls.csv";

export const SOURCE_URL_COLUMNS = ["source_id", "url"];

export const SOURCE_FILE_COLUMNS = ["country_code", "law_name", "field", "source_id", "confidence", "checked"];

export const sourceId = (url) => createHash("sha1").update(String(url)).digest("hex").slice(0, 10);

export const CHANGES_FILE = "changes.csv";

// Machine translations of the descriptive values (`lang,source,text`): the app shows them in the interface language,
// marked as machine translations. The key is the exact English text, so an edited value simply loses its translation.
export const TRANSLATIONS_FILE = "value_translations.csv";

export const TRANSLATION_COLUMNS = ["lang", "source", "text"];

export const TRANSLATION_LANGS = ["spa", "fra", "deu", "por"];

export const translationFile = (lang) => `translations.${lang}.json`;

export const SOURCE_COLUMNS = ["country_code", "law_name", "field", "url", "confidence", "checked"];

export const CHANGE_COLUMNS = ["date", "country_code", "law_name", "field", "old_value", "new_value"];

// `field` of a change that adds or removes a whole row.
export const ROW_CHANGE = "row";

export const COUNTRY_FIELDS = ["country_code", "country_name", "region"];

/** Whether a column holds what the law says: not the country's own columns nor the bookkeeping ones. Only those have a source. */
export const isContentField = (field, { columns, metaFields }) => columns.includes(field) && !metaFields.includes(field) && !COUNTRY_FIELDS.includes(field);
export const tldOf = (code) => code.toLowerCase();
