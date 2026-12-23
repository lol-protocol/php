// The filters offered, and the config the filtering engine takes.
import { TREATY_ORDER } from "./module.js";
import { FLAG_ORDER, REGION_ORDER, SOURCE_ORDER, rank } from "./orders.js";
import { SEARCH_SCOPES } from "./search.js";
import { bucketYears } from "./term.js";

export const FACETS = [
  {
    id: "region",
    kind: "multi",
    match: "any",
    values: (row) => [row.region],
    order: (a, b) => rank(REGION_ORDER, a.value) - rank(REGION_ORDER, b.value),
  },
  {
    // A jurisdiction must be party to *every* selected treaty.
    id: "treaty",
    kind: "multi",
    match: "all",
    values: (row) => row.treaties,
    order: (a, b) => rank(TREATY_ORDER, a.value) - rank(TREATY_ORDER, b.value) || (a.value < b.value ? -1 : 1),
  },
  {
    id: "term",
    kind: "multi",
    match: "any",
    values: (row) => [row.termBucket],
    order: (a, b) => {
      const x = bucketYears(a.value);
      const y = bucketYears(b.value);
      return x === y ? 0 : x < y ? -1 : 1;
    },
  },
  { id: "ptype", kind: "multi", match: "any", values: (row) => [row.protection_type] },
  // Verified first: the order in which a reader should trust the rows.
  { id: "source", kind: "multi", match: "any", values: (row) => [row.data_status], order: (a, b) => rank(SOURCE_ORDER, a.value) - rank(SOURCE_ORDER, b.value) },
  // Rows that need a look: an upcoming change, or a last check over a year old.
  { id: "flag", kind: "multi", match: "any", values: (row) => row.flags, order: (a, b) => rank(FLAG_ORDER, a.value) - rank(FLAG_ORDER, b.value) },
];

export const CONFIG = { searchScopes: SEARCH_SCOPES, facets: FACETS };
