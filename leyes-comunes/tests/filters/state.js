import { test } from "node:test";
import assert from "node:assert/strict";

export function defineFiltersStateTests({ filters, util, env }) {
  const { activeFilters, clearFilters, emptyState, facetOptions, pruneState, removeFilter, stateFromParams, stateToParams } = filters;
  const { config, rows, count, data, facet } = env;

  test("facetOptions counts each row once per value and honours custom order", () => {
    assert.deepEqual(facetOptions(rows, config.facets[3]), [
      { value: "English", count: 3 },
      { value: "Russian", count: 1 },
      { value: "Spanish", count: 1 },
    ]);
    assert.deepEqual(facetOptions(rows, config.facets[2]), { min: 2006, max: 2020 });
    const reversed = { ...config.facets[0], order: (a, b) => (a.value < b.value ? 1 : -1) };
    assert.deepEqual(facetOptions(rows, reversed).map((o) => o.value), ["europe", "asia_pacific", "americas"]);
  });

  test("state round-trips through the URL and survives junk", () => {
    const state = emptyState(config);
    Object.assign(state, { q: "data protection", scope: "name", country: "us" });
    state.facets = { region: ["americas", "europe"], tag: ["x"], year: { from: 2010, to: null }, lang: "English" };

    const query = stateToParams(state, config).toString();
    assert.deepEqual(stateFromParams(new URLSearchParams(query), config), state);
    assert.equal(stateToParams(emptyState(config), config).toString(), "");

    const junk = stateFromParams(new URLSearchParams("in=zzz&country=../x&year=abc&region=,,&q=" + "a".repeat(500)), config);
    assert.equal(junk.scope, "all");
    assert.equal(junk.country, "");
    assert.deepEqual(junk.facets.year, { from: null, to: null });
    assert.deepEqual(junk.facets.region, []);
    assert.equal(junk.q.length, 200);
  });

  test("pruneState removes values that do not exist in the data", () => {
    const state = emptyState(config);
    state.country = "zz";
    state.facets.region = ["americas", "mars"];
    state.facets.lang = "Klingon";
    const pruned = pruneState(state, config, rows);
    assert.equal(pruned.country, "");
    assert.deepEqual(pruned.facets.region, ["americas"]);
    assert.equal(pruned.facets.lang, "");
  });

  test("chips can be listed, removed one by one and cleared without losing the query", () => {
    let state = emptyState(config);
    state.q = "act";
    state.country = "us";
    state.facets.region = ["americas", "europe"];
    state.facets.year = { from: 2000, to: 2010 };

    const chips = activeFilters(state, config);
    assert.deepEqual(chips.map((c) => `${c.facet}:${c.value}`), ["country:us", "region:americas", "region:europe", "year:2000–2010"]);

    state = removeFilter(state, config, chips[1]);
    assert.deepEqual(state.facets.region, ["europe"]);
    state = removeFilter(state, config, chips[0]);
    assert.equal(state.country, "");
    state = removeFilter(state, config, { facet: "year", value: "x" });
    assert.deepEqual(state.facets.year, { from: null, to: null });

    const cleared = clearFilters({ ...state, q: "keep me", scope: "name" }, config);
    assert.equal(cleared.q, "keep me");
    assert.equal(cleared.scope, "name");
    assert.deepEqual(activeFilters(cleared, config), []);
  });
}
