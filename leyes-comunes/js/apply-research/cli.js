// The command line of apply-research: arguments, a short report.
import { keptLines, readBatch, readResearch } from "./read.js";
import { cliArgs } from "../cli-args.js";

export function makeMain({ applyResearch, parse }) {
  return function main(argv = process.argv.slice(2)) {
    const { option, has, dry, positional: [file] } = cliArgs(argv);
    if (!file || has("help")) {
      console.log("Usage: npm run apply-research -- <research.csv> [--batch=<CODE | name | region file>] [--min=low|medium|high] [--dry]");
      console.log("The csv has the header code,field,value,conf,source. Afterwards: npm run build && npm run changes");
      return file ? 0 : 2;
    }
    const report = applyResearch({ research: readResearch(file, parse), batch: option("batch") ? readBatch(option("batch")) : {}, min: option("min") ?? "low", write: !dry });
    console.log(`${dry ? "Would add" : "Added"} ${report.added.length} new law(s), patched ${report.patched.length}, ${report.nolaw.length} without a law, ${report.skipped.length} skipped, ${report.kept.length} weak value(s) not applied`);
    for (const a of report.added) console.log(`  + ${a.code} ${a.law} [${a.confidence}]`);
    for (const p of report.patched) console.log(`  ~ ${p.code} ${p.law}: ${p.fields.join(", ")}`);
    for (const n of report.nolaw) console.log(`  - ${n.code} no law found: ${n.reason}`);
    for (const s of report.skipped) console.log(`  ! ${s.code} skipped: ${s.why}`);
    for (const line of keptLines(report.kept)) console.log(line);
    if (!dry && (report.added.length || report.patched.length)) console.log("Now run: npm run build && npm run changes");
    return 0;
  };
}
