// What is specific to this module: where its files are, its columns and the values they may take.
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), "..", "..", "..");
export const MODULE = "privacy-laws";
// The data folder: what people edit (source/), what the build writes (built/) and what is downloaded (cache/, not in git).
export const DATA_ROOT = join(ROOT, "countries");
export const SOURCE_DIR = join(DATA_ROOT, "source");
export const BUILT_DIR = join(DATA_ROOT, "built");
export const MASTER_CSV = join(SOURCE_DIR, "privacy_laws_master.csv");
// Where the master CSV was before source/ and built/ existed: `npm run changes` still reads a base that has it there.
// @deprecated since 2026-12-17 (#1014): only for `npm run changes --since=<a revision from before the split>`; kept as a
// reference, it can stop being read once no open PR has its base before that commit.
export const LEGACY_MASTER_CSVS = [join(DATA_ROOT, "privacy_laws_master.csv")];

export const COLUMNS = [
  "country_code",
  "country_name",
  "region",
  "law_name",
  "jurisdiction",
  "enactment_date",
  "effective_date",
  "scope",
  "applies_to",
  "key_requirements",
  "data_categories",
  "retention_period",
  "enforcement_authority",
  "penalties_range",
  "exemptions",
  "deceased_data",
  "research_exemption",
  "genetic_data",
  "website_url",
  "language",
  "frameworks",
  "frameworks_not",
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
//   field_sources.csv  where one value of one law comes from (law_name may be empty when the country has a single law)
//   changes.csv        what changed in a row and when (written by `npm run changes`)
export const TRANSLATED_FIELDS = [
  "scope",
  "applies_to",
  "key_requirements",
  "data_categories",
  "retention_period",
  "penalties_range",
  "exemptions",
  "deceased_data",
  "research_exemption",
  "genetic_data",
];

export const REGIONS = [
  "europe",
  "americas",
  "asia_pacific",
  "middle_east_africa",
];

// International privacy frameworks a country takes part in (`/`-separated in the CSV).
//   GDPR         EU/EEA state: the GDPR applies directly
//   EU-Adequacy  European Commission adequacy decision in force (full or partial)
//   CoE-108      Party to Council of Europe Convention 108 (or 108+)
//   APEC-CBPR    Participant in the APEC / Global CBPR system
export const FRAMEWORKS = ["GDPR", "EU-Adequacy", "CoE-108", "APEC-CBPR"];

/** Columns that cannot be empty in a law row. */
export const REQUIRED_FIELDS = [
  "country_code",
  "country_name",
  "region",
  "law_name",
  "jurisdiction",
  "enactment_date",
  "effective_date",
  "enforcement_authority",
  "website_url",
  "language",
];
