// The fixed orders of regions, treaties, sources and flags.

export const REGION_ORDER = ["europe", "americas", "asia_pacific", "middle_east_africa"];

export const TREATY_ORDER = ["Berne", "TRIPS", "WCT", "WPPT"];

export const SOURCE_ORDER = ["verified", "researched", "curated"];

export const FLAG_ORDER = ["pending", "review"];

export const rank = (order, value) => {
  const index = order.indexOf(value);
  return index < 0 ? order.length : index;
};
