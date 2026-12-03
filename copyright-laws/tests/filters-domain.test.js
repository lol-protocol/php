import { test } from "node:test";
import assert from "node:assert/strict";
import { hydrate } from "../app/lib/data.js";
import { bucketYears, parseLifeTerm, termBucket } from "../app/lib/domain.js";
import { facetOptions } from "../app/lib/filters.js";
import { rows } from "./helpers/filters-synthetic.js";
import { bundle, data, facet } from "./helpers/filters-real.js";

test("parseLifeTerm reads 'life + N years' and nothing else", () => {
  assert.equal(parseLifeTerm("Author's life + 70 years"), 70);
  assert.equal(parseLifeTerm("Author's life + 70 years or 95 years (works for hire)"), 70);
  assert.equal(parseLifeTerm("Author's life + 50 years (first publication)"), 50);
  assert.equal(parseLifeTerm("author's LIFE+100 YEARS"), 100);
  assert.equal(parseLifeTerm("95 years from publication"), null);
  assert.equal(parseLifeTerm(""), null);
  assert.equal(parseLifeTerm(undefined), null);
  assert.equal(termBucket(70), "life-70");
  assert.equal(termBucket(null), "other");
  assert.equal(bucketYears("life-100"), 100);
  assert.equal(bucketYears("other"), Infinity);
});

test("hydrate flattens jurisdictions into rows with treaties and term buckets", () => {
  assert.equal(data.rows.length, bundle.jurisdictions.reduce((n, j) => n + j.laws.length, 0));
  assert.equal(new Set(data.rows.map((r) => r.id)).size, data.rows.length);
  const gb = data.rows.find((r) => r.country_code === "GB");
  assert.equal(gb.law_name, "Copyright, Designs and Patents Act 1988");
  assert.deepEqual(gb.treaties.slice(0, 3), ["Berne", "TRIPS", "WCT"]); // always in Berne/TRIPS/WCT/WPPT order
  assert.equal(gb.termBucket, "life-70");
  const ru = data.rows.find((r) => r.country_code === "RU");
  assert.ok(ru.treaties.includes("Berne") && ru.treaties.includes("TRIPS"));
  const tw = data.rows.find((r) => r.country_code === "TW");
  assert.deepEqual(tw.treaties, ["TRIPS"]);
  assert.ok(tw.treatiesNot.includes("Berne"));
  for (const r of data.rows) {
    // every treaty is in exactly one of the three states
    assert.deepEqual([...r.treaties, ...r.treatiesNot, ...r.treatiesUnconfirmed].sort(), ["Berne", "TRIPS", "WCT", "WPPT"].sort(), r.country_code);
  }
});

test("facet options are derived from the data, in a meaningful order", () => {
  assert.deepEqual(facetOptions(data.rows, facet("region")).map((o) => o.value), ["europe", "americas", "asia_pacific", "middle_east_africa"]);
  assert.deepEqual(facetOptions(data.rows, facet("treaty")).map((o) => o.value), ["Berne", "TRIPS", "WCT", "WPPT"]);
  // Term buckets come from the data and run from the shortest to the longest term.
  const years = [...new Set(data.rows.map((r) => r.termYears).filter((y) => y != null))].sort((x, y) => x - y);
  assert.deepEqual(
    facetOptions(data.rows, facet("term")).map((o) => o.value),
    [...years.map((y) => `life-${y}`), ...(data.rows.some((r) => r.termYears == null) ? ["other"] : [])] // a term with no "life + N years" goes last
  );
  assert.ok(years.includes(50) && years.includes(70), "the common terms must be present");
  // The Marshall Islands (a 1991 recordings act, no general copyright law) are the only "Related rights" row, so
  // from there on the protection-type filter has two options and the UI shows it.
  assert.deepEqual(facetOptions(data.rows, facet("ptype")).map((o) => o.value), ["Copyright", "Related rights"]);
});
