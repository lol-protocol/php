// The command line of apply-research: arguments, a short report.
import { readBatch, readResearch } from "./read.js";

export function makeMain({ applyResearch, parse }) {
  return function main(argv = process.argv.slice(2)) {
    const file = argv.find((a) => !a.startsWith("--"));
    const option = (name) => argv.find((a) => a.startsWith(`--${name}=`))?.slice(name.length + 3);
    if (!file || argv.includes("--help")) {
      console.log("Usage: npm run apply-research -- <research.csv> [--batch=<CODE | name | region file>] [--min=low|medium|high] [--dry]");
      console.log("The csv has the header code,field,value,conf,source. Afterwards: npm run build && npm run changes");
      return file ? 0 : 2;
    }
    const report = applyResearch({ research: readResearch(file, parse), batch: option("batch") ? readBatch(option("batch")) : {}, min: option("min") ?? "low", write: !argv.includes("--dry") });
    console.log(`${argv.includes("--dry") ? "Would add" : "Added"} ${report.added.length} new law(s), patched ${report.patched.length}, ${report.nolaw.length} without a law, ${report.skipped.length} skipped`);
    for (const a of report.added) console.log(`  + ${a.code} ${a.law} [${a.confidence}]`);
    for (const p of report.patched) console.log(`  ~ ${p.code} ${p.law}: ${p.fields.join(", ")}`);
    for (const n of report.nolaw) console.log(`  - ${n.code} no law found: ${n.reason}`);
    for (const s of report.skipped) console.log(`  ! ${s.code} skipped: ${s.why}`);
    if (!argv.includes("--dry") && (report.added.length || report.patched.length)) console.log("Now run: npm run build && npm run changes");
    return 0;
  };
}
