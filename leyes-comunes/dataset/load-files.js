// Reading the master CSV and the side files next to it.
import { existsSync, readFileSync } from "node:fs";
import { dirname, join } from "node:path";

export function makeLoaders({ masterCsv, parseMaster }) {
  function loadMaster(path = masterCsv) {
    try {
      return parseMaster(readFileSync(path, "utf-8"));
    } catch (error) {
      error.message = `${path}: ${error.message}`;
      throw error;
    }
  }

  /** Reads a side file next to the master CSV; a missing file is an empty table. */
  function loadSide(masterPath, file, columns) {
    const path = join(dirname(masterPath), file);
    if (!existsSync(path)) return { rows: [], header: columns, path };
    const { records, header } = parseMaster(readFileSync(path, "utf-8"));
    return { rows: records, header: records.length ? header : columns, path };
  }

  return { loadMaster, loadSide };
}
