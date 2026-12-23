// The filters offered, and the config the filtering engine takes.
import { FLAG_FACET, MEMBERSHIP_FACET, REGION_FACET, SOURCE_FACET } from "./facets-common.js";
import { SEARCH_SCOPES } from "./search.js";
import { byTerm } from "./term.js";

export const FACETS = [
  REGION_FACET,
  MEMBERSHIP_FACET,
  { id: "term", kind: "multi", match: "any", values: (row) => [row.termBucket], order: (a, b) => byTerm(a.value, b.value) },
  { id: "ptype", kind: "multi", match: "any", values: (row) => [row.protection_type] },
  SOURCE_FACET,
  FLAG_FACET,
];

export const CONFIG = { searchScopes: SEARCH_SCOPES, facets: FACETS };
