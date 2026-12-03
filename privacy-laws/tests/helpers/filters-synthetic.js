// A tiny synthetic dataset for the filtering engine tests.
import { buildIndex, emptyState, filterRows } from "../../app/lib/filters.js";

/* ---------- Generic engine, on a tiny synthetic dataset ---------- */

export const config = {
  searchScopes: [
    { id: "all", fields: ["name", "text", "code"] },
    { id: "name", fields: ["name"] },
  ],
  facets: [
    { id: "region", kind: "multi", match: "any", values: (r) => [r.region] },
    { id: "tag", kind: "multi", match: "all", values: (r) => r.tags },
    { id: "year", kind: "range", values: (r) => r.year },
    { id: "lang", kind: "select", values: (r) => r.langs },
  ],
};
export const rows = buildIndex(
  [
    { id: "a", tld: "pe", code: "PE", name: "Perú", text: "Ley de protección de datos", region: "americas", tags: ["x", "y"], year: 2011, langs: ["Spanish"] },
    { id: "b", tld: "us", code: "US", name: "United States", text: "Consumer privacy act", region: "americas", tags: ["x"], year: 2020, langs: ["English"] },
    { id: "c", tld: "ru", code: "RU", name: "Russia", text: "Federal law on personal data", region: "europe", tags: [], year: 2006, langs: ["Russian", "English"] },
    { id: "d", tld: "au", code: "AU", name: "Australia", text: "Privacy Act 1988", region: "asia_pacific", tags: ["x", "y"], year: null, langs: ["English"] },
  ],
  config
);
export const ids = (patch = {}, top = {}) => {
  const state = { ...emptyState(config), ...top };
  state.facets = { ...state.facets, ...patch };
  return filterRows(rows, state, config).map((r) => r.id);
};
