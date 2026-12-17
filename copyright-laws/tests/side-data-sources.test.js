import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { BUILT_DIR, ROW_CHANGE, newerSourceWarnings, validateChanges, validateSources, withSideData } from "../scripts/lib/dataset.js";
import { changes, records, sources } from "./helpers/side-data-env.js";

test("field sources must point at a real law, a content column and a public URL", () => {
  const single = records.find((r) => records.filter((x) => x.country_code === r.country_code).length === 1);
  const ok = { country_code: single.country_code, law_name: "", field: "fair_use_exceptions", url: "https://example.org/a", confidence: "medium", checked: "2026-10-15" };
  assert.deepEqual(validateSources([ok], records), []);
  assert.match(validateSources([{ ...ok, field: "confidence" }], records)[0], /content column/);
  assert.match(validateSources([{ ...ok, url: "http://127.0.0.1/x" }], records)[0], /public http/);
  assert.match(validateSources([{ ...ok, checked: "yesterday" }], records)[0], /checked must be a real/);
  assert.match(validateSources([{ ...ok, country_code: "ZZ" }], records)[0], /no law ZZ/);
  assert.match(validateSources([ok, ok], records)[0], /second source/);
  // "(unconfirmed)" in the text and a medium/high confidence in the source cannot both hold.
  const marked = records.map((r) => (r === single ? { ...r, fair_use_exceptions: "Private copy (unconfirmed)" } : r));
  assert.match(validateSources([ok], marked)[0], /ends in "\(unconfirmed\)" but its source says confidence medium/);
  assert.deepEqual(validateSources([{ ...ok, confidence: "low" }], marked), []);
  // A jurisdiction with two laws: an entry must say which one.
  const two = [...records, { ...single, law_name: "Second Act" }];
  assert.match(validateSources([ok], two)[0], /law_name is required/);
  assert.deepEqual(validateSources([{ ...ok, law_name: "Second Act" }], two), []);
  assert.match(validateSources([], records, ["a", "b"])[0], /header must be exactly/);
});

test("the change history only accepts dated entries about known columns", () => {
  const ok = { date: "2026-10-15", country_code: "FR", law_name: "x", field: "fair_use_exceptions", old_value: "a", new_value: "b" };
  assert.deepEqual(validateChanges([ok, { ...ok, field: ROW_CHANGE }]), []);
  assert.match(validateChanges([{ ...ok, field: "nope" }])[0], /field must be a column/);
  assert.match(validateChanges([{ ...ok, date: "2026-13-01" }])[0], /date must be a real/);
});

test("the real side files are valid and attach to the laws", () => {
  assert.ok(sources.length > 100, `${sources.length} field sources`);
  assert.ok(changes.length > 100, `${changes.length} recorded changes`);
  const laws = withSideData(records, sources, changes);
  assert.equal(laws.reduce((n, law) => n + Object.keys(law.sources).length, 0), sources.length, "every source belongs to one law");
  const cl = laws.find((law) => law.country_code === "SA");
  assert.ok(cl.changes.some((c) => c.field === "law_name" && /Saudi Copyright Law/.test(c.from)), "Saudi Arabia's history shows the replaced law");
  assert.ok(cl.changes.every((c, i, all) => i === 0 || all[i - 1].date >= c.date), "newest first");
  const published = JSON.parse(readFileSync(join(BUILT_DIR, "sa", "laws.json"), "utf-8"))[0];
  assert.deepEqual(Object.keys(published.sources).sort(), Object.keys(cl.sources).sort());
  assert.equal(published.changes.length, cl.changes.length);
});

test("a source checked after its row's last_checked is flagged", () => {
  const law = { ...records[0], last_checked: "2026-01-01" };
  const sources = [{ country_code: law.country_code, law_name: law.law_name, field: "notes", url: "https://example.org/", confidence: "low", checked: "2026-02-01" }];
  assert.match(newerSourceWarnings(sources, [law])[0], /bring last_checked up to date/);
  assert.deepEqual(newerSourceWarnings([{ ...sources[0], checked: "2026-01-01" }], [law]), []);
  assert.deepEqual(newerSourceWarnings(sources, records), [], "the committed data has no source newer than its row");
});
