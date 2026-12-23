// The filters offered, and the config the filtering engine takes.
import { FLAG_FACET, MEMBERSHIP_FACET, REGION_FACET, SOURCE_FACET } from "./facets-common.js";
import { SEARCH_SCOPES } from "./search.js";

export const FACETS = [
  REGION_FACET,
  MEMBERSHIP_FACET,
  FLAG_FACET,
  { id: "year", kind: "range", values: (row) => row.effectiveYear },
  SOURCE_FACET,
  { id: "language", kind: "select", values: (row) => row.languages },
];

export const CONFIG = { searchScopes: SEARCH_SCOPES, facets: FACETS };
