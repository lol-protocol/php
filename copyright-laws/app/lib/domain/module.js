// What the shared parts of the page need to know about this module: what it calls an entry and the memberships it follows.

/** One entry of the data: its name, the folder and list of the data, and the text with its plural forms. */
export const UNIT = { one: "jurisdiction", many: "jurisdictions", label: "unit.jurisdiction" };

export const TREATY_ORDER = ["Berne", "TRIPS", "WCT", "WPPT"];

/** The treaties of each law, with three states: takes part, confirmed that it does not, and not confirmed. */
export const MEMBERSHIP = {
  id: "treaty", // facet, and prefix of the full names in the translations
  order: TREATY_ORDER,
  columns: { yes: "treaties_signatory", no: "treaties_not_party" }, // of the data
  lists: { yes: "treaties", no: "treatiesNot", unconfirmed: "treatiesUnconfirmed" }, // of a row, once enriched
  labels: { yes: "card.treaties", no: "card.notParty" },
};
