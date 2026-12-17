// What is specific to this module: where its files are, its columns and the values they may take.
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), "..", "..", "..");
export const MODULE = "copyright-laws";
// The data folder: what people edit (source/), what the build writes (built/) and what is downloaded (cache/, not in git).
export const DATA_ROOT = join(ROOT, "jurisdictions");
export const SOURCE_DIR = join(DATA_ROOT, "source");
export const BUILT_DIR = join(DATA_ROOT, "built");
export const MASTER_CSV = join(SOURCE_DIR, "copyright_laws_master.csv");
// Where the master CSV was before source/ and built/ existed: `npm run changes` still reads a base that has it there.
// @deprecated since 2026-12-17 (#1014): only for `npm run changes --since=<a revision from before the split>`; kept as a
// reference, it can stop being read once no open PR has its base before that commit.
export const LEGACY_MASTER_CSVS = [join(DATA_ROOT, "copyright_laws_master.csv")];

export const COLUMNS = [
  "country_code",
  "country_name",
  "region",
  "law_name",
  "protection_type",
  "term_of_protection",
  "author_rights",
  "moral_rights",
  "orphan_works",
  "digital_protection",
  "fair_use_exceptions",
  "registration_required",
  "enforcement_body",
  "treaties_signatory",
  "treaties_not_party",
  "linked_resources",
  "notes",
  "pending_change",
  "pending_date",
  "data_status",
  "confidence",
  "last_checked",
];
// Bookkeeping columns: not content, so neither sourced per field nor recorded in the change history.
export const META_FIELDS = ["data_status", "confidence", "last_checked"];

// Side files next to the master CSV.
//   field_sources.csv  where one value of one law comes from (law_name may be empty when the jurisdiction has a single law)
//   changes.csv        what changed in a row and when (written by `npm run changes`)
export const TRANSLATED_FIELDS = [
  "term_of_protection",
  "author_rights",
  "moral_rights",
  "orphan_works",
  "digital_protection",
  "fair_use_exceptions",
  "registration_required",
];

export const REGIONS = [
  "europe",
  "americas",
  "asia_pacific",
  "middle_east_africa",
];

export const PROTECTION_TYPES = [
  "Copyright",
  "Related rights",
  "Database rights",
  "Moral rights",
];

export const TREATIES = ["Berne", "TRIPS", "WCT", "WPPT"];

/** Columns that cannot be empty in a law row. */
export const REQUIRED_FIELDS = [
  "country_code",
  "country_name",
  "region",
  "law_name",
  "protection_type",
  "term_of_protection",
  "enforcement_body",
];
