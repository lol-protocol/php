// Shared by the apply-research tests: a sandbox copy of the data and the fixtures they use.
import { copyFileSync, mkdtempSync } from "node:fs";
import { tmpdir } from "node:os";
import { basename, join } from "node:path";
import { parse } from "csv-parse/sync";
import * as real from "../../scripts/lib/dataset.js";
import { createApplyResearch } from "../../../leyes-comunes/apply-research-core.js";

/** A copy of the data in a temporary folder, so the test never touches the real CSVs. */
export function sandbox() {
  const dir = mkdtempSync(join(tmpdir(), "apply-research-"));
  const master = join(dir, basename(real.MASTER_CSV));
  copyFileSync(real.MASTER_CSV, master);
  for (const file of [real.SOURCES_FILE, real.SOURCE_URLS_FILE]) copyFileSync(join(real.DATA_DIR, file), join(dir, file));
  const dataset = { ...real, MASTER_CSV: master };
  return { dataset, master, run: createApplyResearch({ dataset, parse }) };
}
// The real data may hold rows checked today, so the tests date their own edits with today too.
export const TODAY = real.todayIso();
export const facts = (code, rows) => rows.map(([field, value, conf, source = "https://example.org/src"]) => ({ code, field, value, conf, source }));

export const NEW = [
  ["law_name", "Data Protection Act 2001", "medium"],
  ["jurisdiction", "Data Protection Office", "medium"],
  ["enactment_date", "2001-03-04", "medium"],
  ["effective_date", "2001-09-01", "medium"],
  ["enforcement_authority", "Data Protection Office (unknown acronym)", "low"],
  ["website_url", "https://example.org/law", "medium"],
  ["language", "English", "medium"],
  ["retention_period", "Five years (art. 9)", "low"],
];
