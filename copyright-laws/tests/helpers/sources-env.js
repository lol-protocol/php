// Shared by the sources tests: a sandbox copy of the data and the fixtures they use.
import { copyFileSync, mkdtempSync } from "node:fs";
import { tmpdir } from "node:os";
import { basename, join } from "node:path";
import * as real from "../../scripts/lib/dataset.js";
import { createSources } from "../../../leyes-comunes/sources-core.js";

/** A copy of the data in a temporary folder, so the test never touches the real CSVs. */
export function sandbox() {
  const dir = mkdtempSync(join(tmpdir(), "sources-"));
  const master = join(dir, basename(real.MASTER_CSV));
  copyFileSync(real.MASTER_CSV, master);
  for (const file of [real.SOURCES_FILE, real.SOURCE_URLS_FILE]) copyFileSync(join(real.DATA_DIR, file), join(dir, file));
  const dataset = { ...real, MASTER_CSV: master };
  return { dir, master, dataset, run: createSources({ dataset }) };
}
