import { test } from "node:test";
import assert from "node:assert/strict";
import { buildChartBars, bucketYears } from "../app/lib/domain.js";
import { niceScale } from "../app/lib/chart.js";
import { rows } from "./helpers/filters-synthetic.js";
import { count, data, facet } from "./helpers/filters-real.js";

test("copyright filters give the expected counts on the real data", () => {
  // Expected values are derived from the rows themselves, so adding jurisdictions does not break them.
  const expected = (predicate) => data.rows.filter(predicate).length;
  assert.equal(count(""), data.rows.length);
  assert.equal(count("treaty=WCT"), expected((r) => r.treaties.includes("WCT")));
  assert.equal(
    count("treaty=Berne,WCT&region=europe"), // must be party to BOTH
    expected((r) => r.region === "europe" && r.treaties.includes("Berne") && r.treaties.includes("WCT"))
  );
  assert.equal(count("term=life-50"), expected((r) => r.termYears === 50));
  assert.equal(count("term=life-50,life-70"), expected((r) => r.termYears === 50 || r.termYears === 70)); // OR inside the same facet
  assert.equal(
    count("term=life-50&region=asia_pacific"),
    expected((r) => r.termYears === 50 && r.region === "asia_pacific")
  );
  assert.ok(count("term=life-50,life-70") > count("term=life-50") && count("term=life-50") > 0);
  assert.equal(count("q=orphan&in=authority"), 0);
  assert.equal(count("country=mx"), 1);
  assert.equal(count("q=br"), 1); // whole-word match on the country code only
  assert.equal(count("treaty=Hague&term=life-9"), data.rows.length); // unknown values are ignored
});

test("repaired rows are searchable by their real fields", () => {
  assert.equal(count('q="Designs and Patents"'), 1);
  assert.equal(count("q=9,610"), 1);
  assert.ok(count("q=perpetual&in=rights") >= 3);
});

test("chart bars keep the same buckets whatever the filter, so the axis does not jump", () => {
  const all = buildChartBars(data.rows, data.rows);
  const buckets = [...new Set(data.rows.map((r) => r.termBucket))].sort((a, b) => bucketYears(a) - bucketYears(b));
  assert.deepEqual(all.map((b) => b.bucket), buckets);
  assert.equal(all.reduce((n, b) => n + b.value, 0), data.rows.length);

  const europe = data.rows.filter((r) => r.region === "europe");
  const sliced = buildChartBars(europe, data.rows);
  assert.deepEqual(sliced.map((b) => b.bucket), all.map((b) => b.bucket));
  for (const bar of sliced) {
    const inEurope = europe.filter((r) => r.termBucket === bar.bucket).length;
    assert.equal(bar.value, inEurope);
    assert.equal(bar.items.length, inEurope);
  }
  assert.equal(sliced.find((b) => b.bucket === "life-70").value > 0, true);
  assert.ok(sliced.some((b) => b.value === 0), "buckets that no longer match stay on the axis at zero");
});

test("niceScale picks round tick steps", () => {
  assert.deepEqual(niceScale(30), { max: 30, step: 10 });
  assert.deepEqual(niceScale(16), { max: 20, step: 5 });
  assert.deepEqual(niceScale(0), { max: 1, step: 1 });
});
