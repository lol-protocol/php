// Shared by the verify tests: a sandbox copy of the data and the fixtures they use.
import { mkdirSync } from "node:fs";
import { join } from "node:path";
import { parse } from "csv-parse/sync";
import * as real from "../../scripts/lib/dataset.js";
import { makeSandbox } from "../../../leyes-comunes/tests/helpers/sandbox.js";
import { createVerify } from "../../../leyes-comunes/verify-core.js";

/** A copy of the data in a temporary folder, so the test never touches the real CSVs. */
export function sandbox() {
  const { dir, master, dataset } = makeSandbox(real, "verify");
  const work = join(dir, "work");
  mkdirSync(join(work, "out"), { recursive: true });
  return { master, work, verify: createVerify({ dataset, parse }) };
}
export const MARK = /\(unconfirmed\)\s*$/;
export const csv = (rows) => ["code,field,value,conf,source", ...rows.map((r) => r.map((c) => `"${String(c).replace(/"/g, '""')}"`).join(","))].join("\n") + "\n";
