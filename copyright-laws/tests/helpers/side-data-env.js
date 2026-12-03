// Shared by the side-data tests: today, a base row and a row-check shortcut.
import { COLUMNS, loadAndValidate, todayIso, validateRecords } from "../../scripts/lib/dataset.js";

// "Today" for the row checks: rows researched today must not look like they were checked in the future.
export const TODAY = todayIso();
// Always ahead of TODAY, so the "not yet due" case does not expire the day a fixed date passes.
export const AHEAD = `${Number(TODAY.slice(0, 4)) + 1}-12-31`;
export const { records, sources, changes } = loadAndValidate();
export const base = records.find((r) => r.data_status === "researched");
export const check = (patch, options) => validateRecords([{ ...base, ...patch }], COLUMNS, options);
