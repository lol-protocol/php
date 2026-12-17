import { test } from "node:test";
import assert from "node:assert/strict";
import { readdirSync } from "node:fs";
import { join } from "node:path";
import { COLUMNS, BUILT_DIR, REGIONS, buildArtifacts, findOrphans, planWrites, toCsv } from "../scripts/lib/dataset.js";
import { loaded, readJson, records } from "./helpers/data-env.js";

test("every country belongs to a known region", () => {
  for (const record of records) assert.ok(REGIONS.includes(record.region), `${record.country_code}: ${record.region}`);
});

test("generated per-country files and index.json are up to date (run `npm run build`)", () => {
  const artifacts = buildArtifacts(records, loaded);
  const stale = planWrites(artifacts).filter((item) => item.status !== "same");
  assert.deepEqual(stale.map((item) => `${item.status}: ${item.rel}`), []);
  assert.deepEqual(findOrphans(artifacts), []);
});

test("each country has its own folder named with the 2-letter TLD", () => {
  const folders = readdirSync(BUILT_DIR, { withFileTypes: true })
    .filter((entry) => entry.isDirectory())
    .map((entry) => entry.name);
  const countries = new Set(records.map((r) => r.country_code.toLowerCase()));
  assert.deepEqual([...folders].sort(), [...countries].sort());
  for (const folder of folders) {
    assert.match(folder, /^[a-z]{2}$/);
    assert.deepEqual(readdirSync(join(BUILT_DIR, folder)).filter((f) => f !== "texts").sort(), ["info.json", "laws.csv", "laws.json"]);
  }
});

test("index.json agrees with the master CSV and the per-country files", () => {
  const bundle = readJson("index.json");
  assert.equal(bundle.module, "privacy-laws");
  assert.match(bundle.version, /^[0-9a-f]{12}$/);
  assert.deepEqual(bundle.columns, COLUMNS);
  assert.equal(bundle.countries.reduce((sum, c) => sum + c.laws.length, 0), records.length);

  for (const country of bundle.countries) {
    assert.equal(country.tld, country.code.toLowerCase());
    assert.equal(country.lawCount, country.laws.length);
    assert.deepEqual(readJson(country.tld, "info.json"), {
      code: country.code,
      name: country.name,
      tld: country.tld,
      region: country.region,
      lawCount: country.lawCount,
    });
    const full = readJson(country.tld, "laws.json");
    assert.equal(full.length, country.laws.length);
    full.forEach((law, index) => {
      assert.equal(law.country_code, country.code);
      assert.equal(law.law_name, country.laws[index].law_name);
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
