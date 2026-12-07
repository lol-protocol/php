// What the filtering tests share: a tiny synthetic dataset and the module's real one.
// `filters`, `data` and `domain` are the module's own app/lib modules; `bundle` is its parsed index.json.
export function makeFiltersEnv({ filters, data: dataMod, domain, bundle }) {
  const { buildIndex, emptyState, filterRows, pruneState, stateFromParams } = filters;
  const { CONFIG, enrichRow } = domain;

  /* ---------- Generic engine, on a tiny synthetic dataset ---------- */
  const config = {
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
  const rows = buildIndex(
    [
      { id: "a", tld: "pe", code: "PE", name: "Perú", text: "Ley de protección de datos", region: "americas", tags: ["x", "y"], year: 2011, langs: ["Spanish"] },
      { id: "b", tld: "us", code: "US", name: "United States", text: "Consumer privacy act", region: "americas", tags: ["x"], year: 2020, langs: ["English"] },
      { id: "c", tld: "ru", code: "RU", name: "Russia", text: "Federal law on personal data", region: "europe", tags: [], year: 2006, langs: ["Russian", "English"] },
      { id: "d", tld: "au", code: "AU", name: "Australia", text: "Privacy Act 1988", region: "asia_pacific", tags: ["x", "y"], year: null, langs: ["English"] },
    ],
    config
  );
  const ids = (patch = {}, top = {}) => {
    const state = { ...emptyState(config), ...top };
    state.facets = { ...state.facets, ...patch };
    return filterRows(rows, state, config).map((r) => r.id);
  };

  /* ---------- The real dataset, hydrated, and the helpers to query it ---------- */
  const data = dataMod.hydrate(bundle, enrichRow);
  buildIndex(data.rows, CONFIG);
  const count = (query) =>
    filterRows(data.rows, pruneState(stateFromParams(new URLSearchParams(query), CONFIG), CONFIG, data.rows), CONFIG).length;
  const facet = (id) => CONFIG.facets.find((f) => f.id === id);

  return { config, rows, ids, data, count, facet };
}
