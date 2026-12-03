// Shared by the verify tests: a sandbox copy of the data and the fixtures they use.
import { copyFileSync, mkdirSync, mkdtempSync } from "node:fs";
import { tmpdir } from "node:os";
import { basename, join } from "node:path";
import { parse } from "csv-parse/sync";
import * as real from "../../scripts/lib/dataset.js";
import { createVerify } from "../../../leyes-comunes/verify-core.js";

/** A copy of the data in a temporary folder, so the test never touches the real CSVs. */
export function sandbox() {
  const dir = mkdtempSync(join(tmpdir(), "verify-"));
  const master = join(dir, basename(real.MASTER_CSV));
  copyFileSync(real.MASTER_CSV, master);
  for (const file of [real.SOURCES_FILE, real.SOURCE_URLS_FILE]) copyFileSync(join(real.DATA_DIR, file), join(dir, file));
  const dataset = { ...real, MASTER_CSV: master };
  const work = join(dir, "work");
  mkdirSync(join(work, "out"), { recursive: true });
  return { master, work, verify: createVerify({ dataset, parse }) };
}
export const MARK = /\(unconfirmed\)\s*$/;
export const csv = (rows) => ["code,field,value,conf,source", ...rows.map((r) => r.map((c) => `"${String(c).replace(/"/g, '""')}"`).join(","))].join("\n") + "\n";
