// Shared by the data tests: the loaded dataset and two shortcuts.
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { COLUMNS, BUILT_DIR, loadAndValidate, validateRecords } from "../../scripts/lib/dataset.js";

export const loaded = loadAndValidate();
export const { records, errors } = loaded;
export const readJson = (...parts) => JSON.parse(readFileSync(join(BUILT_DIR, ...parts), "utf-8"));
export const validate = (...rows) => validateRecords(rows, COLUMNS).errors;
