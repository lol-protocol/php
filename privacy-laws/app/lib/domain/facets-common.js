// The filters both modules offer. Each module's facets.js puts them in its own order, next to the ones only it has.
import { MEMBERSHIP } from "./module.js";
import { FLAG_ORDER, REGION_ORDER, SOURCE_ORDER, byOrder } from "./orders.js";

export const REGION_FACET = { id: "region", kind: "multi", match: "any", values: (row) => [row.region], order: byOrder(REGION_ORDER) };

/** The frameworks or treaties: an entry must take part in *every* one selected. */
export const MEMBERSHIP_FACET = { id: MEMBERSHIP.id, kind: "multi", match: "all", values: (row) => row[MEMBERSHIP.lists.yes], order: byOrder(MEMBERSHIP.order) };

/** Verified first: the order in which a reader should trust the rows. */
export const SOURCE_FACET = { id: "source", kind: "multi", match: "any", values: (row) => [row.data_status], order: byOrder(SOURCE_ORDER) };

/** Rows that need a look: an upcoming change, or a last check over a year old. */
export const FLAG_FACET = { id: "flag", kind: "multi", match: "any", values: (row) => row.flags, order: byOrder(FLAG_ORDER) };
