// What both modules share lives in leyes-comunes/js/dataset.js; here it is given this module's columns and checks.
import { parse } from "csv-parse/sync";
import { createDataset, createParseMaster } from "../../../../leyes-comunes/js/dataset.js";
import { BUILT_DIR, COLUMNS, MASTER_CSV, META_FIELDS, TRANSLATED_FIELDS } from "./constants.js";
import { validateRecords } from "./validate-records.js";
import { validateSources } from "./validate-sources.js";

export * from "../../../../leyes-comunes/js/dataset.js";
export const parseMaster = createParseMaster(parse);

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
} = createDataset({
  masterCsv: MASTER_CSV,
  builtDir: BUILT_DIR,
  columns: COLUMNS,
  metaFields: META_FIELDS,
  translatedFields: TRANSLATED_FIELDS,
  parseMaster,
  validateRecords,
  validateSources,
});
