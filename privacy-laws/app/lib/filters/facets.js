// Faceted filters: which rows match, and which values each facet offers.
import { makeMatcher, tokenize } from "./search.js";

export function facetActive(facet, selection) {
  if (facet.kind === "multi") return Array.isArray(selection) && selection.length > 0;
  if (facet.kind === "range") return !!selection && (selection.from != null || selection.to != null);
  return !!selection;
}

function matchFacet(facet, row, selection) {
  const values = facet.values(row);
  if (facet.kind === "range") {
    if (values == null) return false;
    return (
      (selection.from == null || values >= selection.from) &&
      (selection.to == null || values <= selection.to)
    );
  }
  if (facet.kind === "select") return values.includes(selection);
  if (facet.match === "all") return selection.every((v) => values.includes(v));
  return values.some((v) => selection.includes(v));
}

/** AND across the query and every active facet; OR (or AND for match:"all") within a facet. */
export function filterRows(rows, state, config) {
  const matchers = tokenize(state.q).map(makeMatcher);
  const scope = config.searchScopes.some((s) => s.id === state.scope)
    ? state.scope
    : config.searchScopes[0].id;
  const active = config.facets.filter((f) => facetActive(f, state.facets[f.id]));

  return rows.filter((row) => {
    if (state.country && row.tld !== state.country) return false;
    if (matchers.length) {
      const haystack = row._hay[scope];
      for (const matches of matchers) if (!matches(haystack)) return false;
    }
    for (const facet of active) {
      if (!matchFacet(facet, row, state.facets[facet.id])) return false;
    }
    return true;
  });
}

/** Distinct values (with row counts) for multi/select facets; {min,max} for range facets. */
export function facetOptions(rows, facet) {
  if (facet.kind === "range") {
    let min = null;
    let max = null;
    for (const row of rows) {
      const v = facet.values(row);
      if (v == null) continue;
      if (min == null || v < min) min = v;
      if (max == null || v > max) max = v;
    }
    return { min, max };
  }
  const counts = new Map();
  for (const row of rows) {
    for (const v of new Set(facet.values(row))) counts.set(v, (counts.get(v) ?? 0) + 1);
  }
  const options = [...counts].map(([value, count]) => ({ value, count }));
  options.sort(facet.order ?? ((a, b) => (a.value < b.value ? -1 : a.value > b.value ? 1 : 0)));
  return options;
}
