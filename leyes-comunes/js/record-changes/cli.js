// The command line of record-changes.
import { execFileSync } from "node:child_process";
import { unrecorded } from "./compare.js";
import { parseArgs } from "./args.js";

export function makeMain({ dataset, recordChanges, writeRecorded }) {
  const { CHANGES_FILE, ROOT, ROW_CHANGE } = dataset;

  function main(argv = process.argv.slice(2)) {
    const options = parseArgs(argv);
    const gitShow = (rev, path) => execFileSync("git", ["show", `${rev}:./${path}`], { cwd: ROOT, encoding: "utf-8", maxBuffer: 64 * 1024 * 1024 });
    const recorded = recordChanges({ ...options, gitShow });
    const { entries, all, changes, addedSince } = recorded;
    if (options.check) {
      const missing = unrecorded(entries, addedSince);
      if (!missing.length) {
        console.log(`✔ every change since ${options.since} is in ${CHANGES_FILE} (${entries.length} compared)`);
        return 0;
      }
      console.error(`✖ ${missing.length} change(s) since ${options.since} are not in ${CHANGES_FILE}. Run: npm run changes -- --since=${options.since}`);
      for (const m of missing.slice(0, 15)) console.error(`  - ${m.country_code} ${m.law_name}: ${m.field}`);
      if (missing.length > 15) console.error(`  … and ${missing.length - 15} more`);
      return 1;
    }
    if (!entries.length) {
      console.log(`✔ no changes since ${options.since}`);
      return 0;
    }
    writeRecorded(recorded);
    const rows = new Set(entries.map((e) => `${e.country_code} ${e.law_name}`));
    const added = entries.filter((e) => e.field === ROW_CHANGE).length;
    console.log(`✔ ${entries.length} change(s) in ${rows.size} row(s) since ${options.since} (${added} added/removed) → ${CHANGES_FILE}`);
    console.log("  Run npm run build to publish them.");
    return 0;
  }

  return main;
}
