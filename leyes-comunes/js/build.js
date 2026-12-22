// Shared engine behind privacy-laws/scripts/reorganize-by-country.js and
// copyright-laws/scripts/reorganize-by-jurisdiction.js: validates the master CSV, builds the generated files and
// either writes them or (--check) fails when they are stale. What differs, the project's ./lib/dataset.js, the
// key of the per-unit list in the artifacts and the unit's name, is passed in.
import { cliArgs } from "./cli-args.js";

const MAX_LISTED = 20;

/** @param {{dataset: object, bundleKey: string, unit: string}} config `bundleKey`: "countries" | "jurisdictions"; `unit`: "country" | "jurisdiction" */
export function createBuild({ dataset, bundleKey, unit }) {
  const { applyWrites, findOrphans, buildArtifacts, loadAndValidate, planWrites } = dataset;

  function load() {
    let loaded;
    try {
      loaded = loadAndValidate();
    } catch (error) {
      console.error(`✖ ${error.message}`);
      return null;
    }
    if (!loaded.errors.length) return loaded;
    console.error(`✖ master CSV is invalid (${loaded.errors.length} problem(s)):`);
    loaded.errors.forEach((e) => console.error(`  - ${e}`));
    return null;
  }

  function reportStale(stale, orphans) {
    console.error("✖ generated data is out of date. Run: npm run build");
    stale.slice(0, MAX_LISTED).forEach((p) => console.error(`  - ${p.status}: ${p.rel}`));
    if (stale.length > MAX_LISTED) console.error(`  … and ${stale.length - MAX_LISTED} more`);
    orphans.forEach((o) => console.error(`  - orphan folder not in master CSV: ${o}/`));
  }

  /** @returns {number} the exit code */
  function main(argv = process.argv.slice(2)) {
    const loaded = load();
    if (!loaded) return 1;
    const artifacts = buildArtifacts(loaded.records, loaded);
    const units = artifacts[bundleKey].length;
    const plan = planWrites(artifacts);
    const orphans = findOrphans(artifacts);
    const stale = plan.filter((p) => p.status !== "same");

    if (cliArgs(argv).has("check")) {
      if (stale.length || orphans.length) return reportStale(stale, orphans), 1;
      console.log(`✔ generated data is up to date (${units} ${bundleKey}, ${loaded.records.length} laws)`);
      return 0;
    }
    applyWrites(plan);
    const count = (status) => plan.filter((p) => p.status === status).length;
    console.log(`✔ ${loaded.records.length} laws in ${units} ${bundleKey} → ${count("new")} new, ${count("changed")} changed, ${count("same")} unchanged files`);
    orphans.forEach((o) => console.warn(`⚠ folder ${o}/ is not in the master CSV any more (left untouched; delete it if the ${unit} was removed)`));
    return 0;
  }

  return { main };
}
