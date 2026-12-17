import { test } from "node:test";
import assert from "node:assert/strict";
import { readdirSync } from "node:fs";
import { join } from "node:path";
import { COLUMNS, BUILT_DIR, PROTECTION_TYPES, REGIONS, TREATIES, buildArtifacts, findOrphans, planWrites, toCsv } from "../scripts/lib/dataset.js";
import { loaded, readJson, records } from "./helpers/data-env.js";

test("regions, protection types and treaties come from the allowed lists", () => {
  for (const record of records) {
    assert.ok(REGIONS.includes(record.region), `${record.country_code}: ${record.region}`);
    assert.ok(PROTECTION_TYPES.includes(record.protection_type), `${record.country_code}: ${record.protection_type}`);
    for (const treaty of record.treaties_signatory.split("/").filter(Boolean)) assert.ok(TREATIES.includes(treaty), treaty);
  }
});

test("generated per-jurisdiction files and index.json are up to date (run `npm run build`)", () => {
  const artifacts = buildArtifacts(records, loaded);
  const stale = planWrites(artifacts).filter((item) => item.status !== "same");
  assert.deepEqual(stale.map((item) => `${item.status}: ${item.rel}`), []);
  assert.deepEqual(findOrphans(artifacts), []);
});

test("each jurisdiction has its own folder named with the 2-letter TLD", () => {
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

test("index.json agrees with the master CSV and the per-jurisdiction files", () => {
  const bundle = readJson("index.json");
  assert.equal(bundle.module, "copyright-laws");
  assert.match(bundle.version, /^[0-9a-f]{12}$/);
  assert.deepEqual(bundle.columns, COLUMNS);
  assert.equal(bundle.jurisdictions.reduce((sum, j) => sum + j.laws.length, 0), records.length);

  for (const jurisdiction of bundle.jurisdictions) {
    assert.equal(jurisdiction.tld, jurisdiction.code.toLowerCase());
    assert.equal(jurisdiction.lawCount, jurisdiction.laws.length);
    assert.deepEqual(readJson(jurisdiction.tld, "info.json"), {
      code: jurisdiction.code,
      name: jurisdiction.name,
      tld: jurisdiction.tld,
      region: jurisdiction.region,
      lawCount: jurisdiction.lawCount,
    });
    const full = readJson(jurisdiction.tld, "laws.json");
    assert.equal(full.length, jurisdiction.laws.length);
    full.forEach((law, index) => {
      assert.equal(law.country_code, jurisdiction.code);
      assert.equal(law.law_name, jurisdiction.laws[index].law_name);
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
