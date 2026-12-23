// The filter state: its empty form, the URL round trip, the chips and how to remove them.
import { facetActive, facetOptions } from "./facets.js";

/** The value of a filter with nothing chosen. */
const emptyValue = (facet) => (facet.kind === "multi" ? [] : facet.kind === "range" ? { from: null, to: null } : "");

const copyOf = (state) => ({ ...state, facets: { ...state.facets } });

export function emptyState(config) {
  const facets = Object.fromEntries(config.facets.map((f) => [f.id, emptyValue(f)]));
  return { q: "", scope: config.searchScopes[0].id, country: "", facets };
}

export function stateToParams(state, config) {
  const params = new URLSearchParams();
  if (state.q) params.set("q", state.q);
  if (state.scope !== config.searchScopes[0].id) params.set("in", state.scope);
  if (state.country) params.set("country", state.country);
  for (const f of config.facets) {
    const v = state.facets[f.id];
    if (!facetActive(f, v)) continue;
    if (f.kind === "multi") params.set(f.id, v.join(","));
    else if (f.kind === "select") params.set(f.id, v);
    else params.set(f.id, `${v.from ?? ""}-${v.to ?? ""}`);
  }
  return params;
}

export function stateFromParams(params, config) {
  const state = emptyState(config);
  state.q = (params.get("q") ?? "").slice(0, 200);

  const scope = params.get("in");
  if (config.searchScopes.some((s) => s.id === scope)) state.scope = scope;

  const country = params.get("country");
  if (/^[a-z]{2}$/.test(country ?? "")) state.country = country;

  for (const f of config.facets) {
    const raw = params.get(f.id);
    if (raw == null) continue;
    if (f.kind === "multi") {
      state.facets[f.id] = raw.split(",").map((s) => s.trim()).filter(Boolean);
    } else if (f.kind === "select") {
      state.facets[f.id] = raw;
    } else {
      const m = /^(\d{1,4})?-(\d{1,4})?$/.exec(raw);
      if (m) state.facets[f.id] = { from: m[1] ? Number(m[1]) : null, to: m[2] ? Number(m[2]) : null };
    }
  }
  return state;
}

/** Drop selections that do not exist in the dataset (stale or hand-edited URLs). */
export function pruneState(state, config, rows) {
  const next = copyOf(state);
  if (next.country && !rows.some((r) => r.tld === next.country)) next.country = "";
  for (const f of config.facets) {
    if (f.kind === "range") continue;
    const known = new Set(facetOptions(rows, f).map((o) => o.value));
    const sel = next.facets[f.id];
    if (f.kind === "multi") next.facets[f.id] = sel.filter((v) => known.has(v));
    else if (sel && !known.has(sel)) next.facets[f.id] = "";
  }
  return next;
}

/** Chips for every active criterion except the free-text query. */
export function activeFilters(state, config) {
  const chips = [];
  if (state.country) chips.push({ facet: "country", value: state.country });
  for (const f of config.facets) {
    const v = state.facets[f.id];
    if (!facetActive(f, v)) continue;
    if (f.kind === "multi") for (const value of v) chips.push({ facet: f.id, value });
    else if (f.kind === "select") chips.push({ facet: f.id, value: v });
    else chips.push({ facet: f.id, value: `${v.from ?? ""}–${v.to ?? ""}` });
  }
  return chips;
}

export function removeFilter(state, config, chip) {
  const next = copyOf(state);
  if (chip.facet === "country") {
    next.country = "";
    return next;
  }
  const facet = config.facets.find((f) => f.id === chip.facet);
  if (!facet) return next;
  next.facets[facet.id] = facet.kind === "multi" ? next.facets[facet.id].filter((v) => v !== chip.value) : emptyValue(facet);
  return next;
}

export function clearFilters(state, config) {
  const fresh = emptyState(config);
  return { ...fresh, q: state.q, scope: state.scope };
}
