// The generated files (built/): up to date, one folder per entry, and in agreement with the master CSV.
import { test } from "node:test";
import assert from "node:assert/strict";
import { readdirSync } from "node:fs";
import { join } from "node:path";

/** ctx: what is each module's own: real (its dataset.js), env (its tests/helpers/data-env.js), P and module, its name. */
export function defineDataGenerated({ real, env, P, module }) {
  const { COLUMNS, BUILT_DIR, buildArtifacts, findOrphans, planWrites, toCsv } = real;
  const { loaded, readJson, records } = env;

  test("generated files of each entry and index.json are up to date (run `npm run build`)", () => {
    const artifacts = buildArtifacts(records, loaded);
    const stale = planWrites(artifacts).filter((item) => item.status !== "same");
    assert.deepEqual(stale.map((item) => `${item.status}: ${item.rel}`), []);
    assert.deepEqual(findOrphans(artifacts), []);
  });

  test("each entry has its own folder named with the 2-letter TLD", () => {
    const folders = readdirSync(BUILT_DIR, { withFileTypes: true })
      .filter((entry) => entry.isDirectory())
      .map((entry) => entry.name);
    const expected = new Set(records.map((r) => r.country_code.toLowerCase()));
    assert.deepEqual([...folders].sort(), [...expected].sort());
    for (const folder of folders) {
      assert.match(folder, /^[a-z]{2}$/);
      assert.deepEqual(readdirSync(join(BUILT_DIR, folder)).filter((f) => f !== "texts").sort(), ["info.json", "laws.csv", "laws.json"]);
    }
  });

  test("index.json agrees with the master CSV and the files of each entry", () => {
    const bundle = readJson("index.json");
    assert.equal(bundle.module, module);
    assert.match(bundle.version, /^[0-9a-f]{12}$/);
    assert.deepEqual(bundle.columns, COLUMNS);
    assert.equal(bundle[P.bundleKey].reduce((sum, entry) => sum + entry.laws.length, 0), records.length);

    for (const entry of bundle[P.bundleKey]) {
      assert.equal(entry.tld, entry.code.toLowerCase());
      assert.equal(entry.lawCount, entry.laws.length);
      assert.deepEqual(readJson(entry.tld, "info.json"), {
        code: entry.code,
        name: entry.name,
        tld: entry.tld,
        region: entry.region,
        lawCount: entry.lawCount,
      });
      const full = readJson(entry.tld, "laws.json");
      assert.equal(full.length, entry.laws.length);
      full.forEach((law, index) => {
        assert.equal(law.country_code, entry.code);
        assert.equal(law.law_name, entry.laws[index].law_name);
      });
    }
  });

  test("generated CSV files defuse spreadsheet formulas", () => {
    const csv = toCsv(["a", "b", "c"], [{ a: "=cmd|' /C calc'!A0", b: "@SUM(1+1)", c: "plain, with comma" }, { a: "-1", b: "+1", c: 'say "hi"' }]);
    assert.equal(
      csv,
      `a,b,c\n"'=cmd|' /C calc'!A0","'@SUM(1+1)","plain, with comma"\n"'-1","'+1","say ""hi"""\n`
    );
  });
}
