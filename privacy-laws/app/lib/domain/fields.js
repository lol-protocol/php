// Which fields the comparison, the card and the change history show, and how they are labelled.

export const COMPARE_CRITERIA = [
  "enactment_date",
  "effective_date",
  "scope",
  "applies_to",
  "key_requirements",
  "data_categories",
  "retention_period",
  "penalties_range",
  "exemptions",
  "deceased_data",
  "research_exemption",
  "genetic_data",
  "frameworks",
  "frameworks_not",
];

// Every content field of a law, in the order the country card lists them.
export const DETAIL_FIELDS = [
  "jurisdiction",
  "enforcement_authority",
  ...COMPARE_CRITERIA.filter((f) => !f.startsWith("frameworks")),
];

// Labels for any column (the change history can name any of them).
export const FIELD_LABEL_KEYS = { law_name: "table.law", jurisdiction: "compare.jurisdiction", enforcement_authority: "table.authority", website_url: "table.reference", notes: "card.notes" };
