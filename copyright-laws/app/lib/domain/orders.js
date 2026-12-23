// The fixed orders of regions, sources and flags.

export const REGION_ORDER = ["europe", "americas", "asia_pacific", "middle_east_africa"];

export const SOURCE_ORDER = ["verified", "researched", "curated"];

export const FLAG_ORDER = ["pending", "review"];

export const rank = (order, value) => {
  const index = order.indexOf(value);
  return index < 0 ? order.length : index;
};

/** Sorts the options of a filter by a fixed order; what the order does not name goes last, by its text. */
export const byOrder = (order) => (a, b) => rank(order, a.value) - rank(order, b.value) || (a.value < b.value ? -1 : a.value > b.value ? 1 : 0);
