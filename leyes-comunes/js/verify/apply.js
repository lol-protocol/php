// Applies every out/*.csv of a plan folder, one law at a time.
import { existsSync, readdirSync } from "node:fs";
import { join } from "node:path";
import { readResearch } from "../apply-research.js";
import { splitByLaw } from "./split.js";

export function makeApply({ applier, parse }) {
  /** Applies every out/*.csv under `dir`, one law at a time. Returns what was patched and what was skipped. */
  function apply({ dir, min = "medium", write = true, today }) {
    const outDir = join(dir, "out");
    const report = { files: 0, patched: [], skipped: [], kept: [], empty: [] };
    if (!existsSync(outDir)) return report;
    for (const file of readdirSync(outDir).filter((f) => f.endsWith(".csv")).sort()) {
      report.files++;
      const rows = readResearch(join(outDir, file), parse);
      if (!rows.length) {
        report.empty.push(file);
        continue;
      }
      for (const block of splitByLaw(rows)) {
        const result = applier.applyResearch({ research: block, min, write, ...(today ? { today } : {}) });
        report.patched.push(...result.patched);
        report.skipped.push(...result.skipped);
        report.kept.push(...result.kept);
      }
    }
    return report;
  }

  return apply;
}
