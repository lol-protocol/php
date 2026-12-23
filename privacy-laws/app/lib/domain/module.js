// What the shared parts of the page need to know about this module: what it calls an entry and the memberships it follows.

/** One entry of the data: its name, the folder and list of the data, and the text with its plural forms. */
export const UNIT = { one: "country", many: "countries", label: "unit.country" };

export const FRAMEWORK_ORDER = ["GDPR", "EU-Adequacy", "CoE-108", "APEC-CBPR"];

/** The frameworks of each law, with three states: takes part, confirmed that it does not, and not confirmed. */
export const MEMBERSHIP = {
  id: "framework", // facet, and prefix of the full names in the translations
  order: FRAMEWORK_ORDER,
  columns: { yes: "frameworks", no: "frameworks_not" }, // of the data
  lists: { yes: "frameworkList", no: "frameworksNot", unconfirmed: "frameworksUnconfirmed" }, // of a row, once enriched
  labels: { yes: "card.frameworks", no: "card.frameworksNot" },
};
