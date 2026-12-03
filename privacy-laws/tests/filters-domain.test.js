import { test } from "node:test";
import assert from "node:assert/strict";
import { hydrate } from "../app/lib/data.js";
import { buildChartBars, labelAxis } from "../app/lib/domain.js";
import { niceScale } from "../app/lib/chart.js";
import { ids, rows } from "./helpers/filters-synthetic.js";
import { bundle, count, data, facet } from "./helpers/filters-real.js";

test("hydrate flattens countries into rows with stable ids and derived fields", () => {
  assert.equal(data.rows.length, bundle.countries.reduce((n, c) => n + c.laws.length, 0));
  assert.equal(new Set(data.rows.map((r) => r.id)).size, data.rows.length);
  const gdpr = data.rows.find((r) => r.country_code === "EU");
  assert.equal(gdpr.id, "eu-0");
  assert.equal(gdpr.region, "europe");
  assert.equal(gdpr.effectiveYear, 2018);
  const swiss = data.rows.find((r) => r.country_code === "CH");
  assert.deepEqual(swiss.languages, ["German", "French", "Italian"]);
});

test("privacy filters give the expected counts on the real data", () => {
  // Expected values are derived from the rows themselves, so adding countries does not break them.
  const expected = (predicate) => data.rows.filter(predicate).length;
  assert.equal(count(""), data.rows.length);
  assert.equal(
    count("region=americas&year=2018-2024"),
    expected((r) => r.region === "americas" && r.effectiveYear >= 2018 && r.effectiveYear <= 2024)
  );
  assert.equal(
    count("language=Spanish&region=europe"),
    expected((r) => r.region === "europe" && r.languages.includes("Spanish"))
  );
  assert.equal(count("q=us"), expected((r) => r.country_code === "US"));
  assert.equal(count("q=br"), 1);
  assert.equal(count("country=us"), expected((r) => r.tld === "us"));
  assert.equal(
    count("year=2018-2018&region=europe"),
    expected((r) => r.region === "europe" && r.effectiveYear === 2018)
  );
  assert.ok(count("year=2018-2018&region=europe") >= 17);
});

test("every framework is in exactly one of three states", () => {
  for (const r of data.rows) {
    assert.deepEqual([...r.frameworkList, ...r.frameworksNot, ...r.frameworksUnconfirmed].sort(), ["APEC-CBPR", "CoE-108", "EU-Adequacy", "GDPR"], r.country_code);
  }
});

test("the framework facet requires every selected framework", () => {
  const withAll = (...wanted) => data.rows.filter((r) => wanted.every((f) => r.frameworkList.includes(f))).length;
  assert.ok(withAll("GDPR") > 0 && withAll("CoE-108") > 0 && withAll("APEC-CBPR") > 0);
  assert.equal(count("framework=GDPR"), withAll("GDPR"));
  assert.equal(count("framework=GDPR,CoE-108"), withAll("GDPR", "CoE-108"));
  assert.ok(withAll("GDPR", "CoE-108") < withAll("GDPR") + withAll("CoE-108"));
  assert.equal(count("framework=GDPR,APEC-CBPR"), 0, "no country is both an EU/EEA state and an APEC CBPR participant");
  assert.equal(count("framework=Nonsense"), data.rows.length, "unknown frameworks are ignored, not turned into an empty result");
});

test("chart bars cover every year in range, including empty ones", () => {
  const bars = buildChartBars(data.rows);
  const years = data.rows.map((r) => r.effectiveYear);
  const [first, last] = [Math.min(...years), Math.max(...years)];
  assert.equal(bars[0].label, String(first));
  assert.equal(bars.at(-1).label, String(last));
  assert.equal(bars.length, last - first + 1);
  assert.equal(bars.reduce((n, b) => n + b.value, 0), data.rows.length);
  const perYear = new Map();
  for (const year of years) perYear.set(year, (perYear.get(year) ?? 0) + 1);
  assert.equal(Math.max(...bars.map((b) => b.value)), Math.max(...perYear.values()));
  assert.deepEqual(buildChartBars([]), []);
});

test("axis labels never sit on adjacent bars", () => {
  const bars = labelAxis(buildChartBars(data.rows));
  const shown = bars.map((b, i) => (b.showLabel ? i : -1)).filter((i) => i >= 0);
  assert.ok(shown.length > 3);
  for (let i = 1; i < shown.length; i++) assert.ok(shown[i] - shown[i - 1] >= 3, `labels too close at ${shown[i - 1]}/${shown[i]}`);
  assert.equal(labelAxis([{ key: "2000" }, { key: "2001" }]).every((b) => b.showLabel !== false), true);
});

test("niceScale picks round tick steps", () => {
  assert.deepEqual(niceScale(17), { max: 20, step: 5 });
  assert.deepEqual(niceScale(1), { max: 1, step: 1 });
  assert.deepEqual(niceScale(30), { max: 30, step: 10 });
  assert.deepEqual(niceScale(0), { max: 1, step: 1 });
});
