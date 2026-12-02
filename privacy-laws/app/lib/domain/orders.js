// The fixed orders of regions, frameworks, sources and flags.

export const REGION_ORDER = ["europe", "americas", "asia_pacific", "middle_east_africa"];

export const FRAMEWORK_ORDER = ["GDPR", "EU-Adequacy", "CoE-108", "APEC-CBPR"];

export const SOURCE_ORDER = ["verified", "researched", "curated"];

export const FLAG_ORDER = ["pending", "review"];

export const rank = (order, value) => {
  const index = order.indexOf(value);
  return index < 0 ? order.length : index;
};

export const byRegionOrder = (a, b) => rank(REGION_ORDER, a.value) - rank(REGION_ORDER, b.value);
