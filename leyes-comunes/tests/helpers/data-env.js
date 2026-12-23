// Shared by the data and side-data tests: a module's loaded dataset, a base row and the shortcuts to check rows.
import { readFileSync } from "node:fs";
import { join } from "node:path";

/** @param {object} real the module's scripts/lib/dataset.js */
export function createDataEnv(real) {
  const loaded = real.loadAndValidate();
  const base = loaded.records.find((r) => r.data_status === "researched");
  // "Today" for the row checks: rows researched today must not look like they were checked in the future.
  const TODAY = real.todayIso();
  return {
    ...loaded,
    loaded,
    base,
    TODAY,
    // Always ahead of TODAY, so the "not yet due" case does not expire the day a fixed date passes.
    AHEAD: `${Number(TODAY.slice(0, 4)) + 1}-12-31`,
    readJson: (...parts) => JSON.parse(readFileSync(join(real.BUILT_DIR, ...parts), "utf-8")),
    validate: (...rows) => real.validateRecords(rows, real.COLUMNS).errors,
    check: (patch, options) => real.validateRecords([{ ...base, ...patch }], real.COLUMNS, options),
  };
}
