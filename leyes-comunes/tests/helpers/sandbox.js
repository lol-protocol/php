// A copy of a module's data in a temporary folder, so a test never touches the real CSVs.
// `real` is the module's scripts/lib/dataset.js; the result is the copy's folder, its master CSV and a dataset that points at it.
import { copyFileSync, mkdtempSync } from "node:fs";
import { tmpdir } from "node:os";
import { basename, join } from "node:path";

export function makeSandbox(real, prefix) {
  const dir = mkdtempSync(join(tmpdir(), `${prefix}-`));
  const master = join(dir, basename(real.MASTER_CSV));
  copyFileSync(real.MASTER_CSV, master);
  for (const file of [real.SOURCES_FILE, real.SOURCE_URLS_FILE]) copyFileSync(join(real.SOURCE_DIR, file), join(dir, file));
  return { dir, master, dataset: { ...real, MASTER_CSV: master } };
}
