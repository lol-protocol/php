// What both modules share lives in leyes-comunes/dataset-core.js; here it is given this module's columns and checks.
import { parse } from "csv-parse/sync";
import { createDataset } from "../../../../leyes-comunes/dataset-core.js";
import { COLUMNS, DATA_DIR, MASTER_CSV, META_FIELDS, TRANSLATED_FIELDS } from "./constants.js";
import { validateRecords } from "./validate-records.js";
import { validateSources } from "./validate-sources.js";

export {
  BUNDLE_FILE,
  CHANGES_FILE,
  CHANGE_COLUMNS,
  CONFIDENCE_LEVELS,
  COUNTRY_FIELDS,
  DATA_STATUSES,
  ROW_CHANGE,
  SCHEMA_VERSION,
  SOURCES_FILE,
  SOURCE_COLUMNS,
  SOURCE_FILE_COLUMNS,
  SOURCE_URLS_FILE,
  SOURCE_URL_COLUMNS,
  STALE_AFTER_DAYS,
  TRANSLATIONS_FILE,
  TRANSLATION_COLUMNS,
  TRANSLATION_LANGS,
  findLaw,
  newerSourceWarnings,
  sourceId,
  staleSourceWarnings,
  tldOf,
  toCsv,
  todayIso,
  translationFile,
  withSideData,
  writeCsv,
} from "../../../../leyes-comunes/dataset-core.js";

export function parseMaster(text) {
  const records = parse(text, {
    columns: true,
    skip_empty_lines: true,
    bom: true,
  });
  const header = records.length ? Object.keys(records[0]) : [];
  return { records, header };
}

// Lo que es igual en los dos módulos vive en leyes-comunes/dataset-core.js; aquí se le da lo de este módulo.
const dataset = createDataset({
  masterCsv: MASTER_CSV,
  dataDir: DATA_DIR,
  columns: COLUMNS,
  metaFields: META_FIELDS,
  translatedFields: TRANSLATED_FIELDS,
  parseMaster,
  validateRecords,
  validateSources,
});
export const {
  loadMaster,
  loadSide,
  loadSources,
  writeSources,
  translatableValues,
  validateTranslations,
  translationDictionaries,
  validateChanges,
  loadAndValidate,
  diffRecords,
  applyWrites,
} = dataset;
