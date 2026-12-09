import { test } from "node:test";
import assert from "node:assert/strict";

export function defineFiltersSearchTests({ filters, util, env }) {
  const { tokenize } = filters;
  const { ids, rows, data, facet } = env;

  test("tokenize keeps quoted phrases together, drops stray quotes and normalises", () => {
    assert.deepEqual(tokenize('Data "subject  rights" Perú "oops'), ["data", "subject rights", "peru", "oops"]);
    assert.deepEqual(tokenize("   "), []);
    assert.deepEqual(tokenize(null), []);
  });

  test("text search is accent- and case-insensitive and ANDs every word", () => {
    assert.deepEqual(ids({}, { q: "PERÚ" }), ["a"]);
    assert.deepEqual(ids({}, { q: "peru datos" }), ["a"]);
    assert.deepEqual(ids({}, { q: "privacy act" }), ["b", "d"]);
    assert.deepEqual(ids({}, { q: "privacy nonexistent" }), []);
    assert.deepEqual(ids({}, { q: '"personal data"' }), ["c"]);
  });

  test("one- and two-letter tokens match whole words only", () => {
    assert.deepEqual(ids({}, { q: "us" }), ["b"]); // not "Russia", "Australia", "Perú ... datos"
    assert.deepEqual(ids({}, { q: "ru" }), ["c"]);
    assert.deepEqual(ids({}, { q: "ust" }), ["d"]); // three letters: plain substring, found inside "Australia"
  });

  test("search scope limits which fields are looked at", () => {
    assert.deepEqual(ids({}, { q: "privacy" }), ["b", "d"]);
    assert.deepEqual(ids({}, { q: "privacy", scope: "name" }), []);
    assert.deepEqual(ids({}, { q: "russia", scope: "name" }), ["c"]);
    assert.deepEqual(ids({}, { q: "russia", scope: "bogus" }), ["c"]); // unknown scope falls back to the default
  });

  test("multi facets: OR by default, AND with match:all", () => {
    assert.deepEqual(ids({ region: ["americas", "europe"] }), ["a", "b", "c"]);
    assert.deepEqual(ids({ tag: ["x"] }), ["a", "b", "d"]);
    assert.deepEqual(ids({ tag: ["x", "y"] }), ["a", "d"]);
  });

  test("range facet: open ends and rows without a value", () => {
    assert.deepEqual(ids({ year: { from: 2010, to: null } }), ["a", "b"]);
    assert.deepEqual(ids({ year: { from: null, to: 2010 } }), ["c"]);
    assert.deepEqual(ids({ year: { from: 2011, to: 2011 } }), ["a"]);
    assert.deepEqual(ids({ year: { from: null, to: null } }), ["a", "b", "c", "d"]); // inactive
  });

  test("select facet matches any of the row's values; country narrows by folder", () => {
    assert.deepEqual(ids({ lang: "English" }), ["b", "c", "d"]);
    assert.deepEqual(ids({ lang: "Russian" }), ["c"]);
    assert.deepEqual(ids({}, { country: "us" }), ["b"]);
  });

  test("criteria combine with AND", () => {
    assert.deepEqual(ids({ region: ["americas"], year: { from: 2015, to: null }, lang: "English" }, { q: "act" }), ["b"]);
  });
}
