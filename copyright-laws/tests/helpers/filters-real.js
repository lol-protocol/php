// The real dataset, hydrated, and the helpers to query it.
import { readFileSync } from "node:fs";
import { hydrate } from "../../app/lib/data.js";
import { CONFIG, enrichRow } from "../../app/lib/domain.js";
import { buildIndex, filterRows, pruneState, stateFromParams } from "../../app/lib/filters.js";

export const bundle = JSON.parse(readFileSync(new URL("../../jurisdictions/index.json", import.meta.url), "utf-8"));
export const data = hydrate(bundle, enrichRow);
buildIndex(data.rows, CONFIG);
export const count = (query) =>
  filterRows(data.rows, pruneState(stateFromParams(new URLSearchParams(query), CONFIG), CONFIG, data.rows), CONFIG).length;
export const facet = (id) => CONFIG.facets.find((f) => f.id === id);
