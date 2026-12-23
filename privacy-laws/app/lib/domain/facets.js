// The filters offered, and the config the filtering engine takes.
import { FRAMEWORK_ORDER } from "./module.js";
import { FLAG_ORDER, SOURCE_ORDER, byRegionOrder, rank } from "./orders.js";
import { SEARCH_SCOPES } from "./search.js";

export const FACETS = [
  { id: "region", kind: "multi", match: "any", values: (row) => [row.region], order: byRegionOrder },
  {
    // A country must take part in *every* selected framework.
    id: "framework",
    kind: "multi",
    match: "all",
    values: (row) => row.frameworkList,
    order: (a, b) => rank(FRAMEWORK_ORDER, a.value) - rank(FRAMEWORK_ORDER, b.value),
  },
  // Rows that need a look: an upcoming change, or a last check over a year old.
  { id: "flag", kind: "multi", match: "any", values: (row) => row.flags, order: (a, b) => rank(FLAG_ORDER, a.value) - rank(FLAG_ORDER, b.value) },
  { id: "year", kind: "range", values: (row) => row.effectiveYear },
  // Verified first: the order in which a reader should trust the rows.
  { id: "source", kind: "multi", match: "any", values: (row) => [row.data_status], order: (a, b) => rank(SOURCE_ORDER, a.value) - rank(SOURCE_ORDER, b.value) },
  { id: "language", kind: "select", values: (row) => row.languages },
];

export const CONFIG = { searchScopes: SEARCH_SCOPES, facets: FACETS };
