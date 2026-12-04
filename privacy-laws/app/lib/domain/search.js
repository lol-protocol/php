// What can be searched: the text fields and the search scopes.

const TEXT_FIELDS = [
  "country_name",
  "country_code",
  "law_name",
  "jurisdiction",
  "enactment_date",
  "effective_date",
  "scope",
  "applies_to",
  "key_requirements",
  "data_categories",
  "retention_period",
  "enforcement_authority",
  "penalties_range",
  "exemptions",
  "deceased_data",
  "research_exemption",
  "genetic_data",
  "language",
  "frameworks",
  "notes",
];

export const SEARCH_SCOPES = [
  { id: "all", fields: TEXT_FIELDS },
  { id: "name", fields: ["country_name", "country_code", "law_name"] },
  { id: "authority", fields: ["jurisdiction", "enforcement_authority"] },
  {
    id: "requirements",
    fields: ["scope", "applies_to", "key_requirements", "data_categories", "retention_period", "exemptions", "deceased_data", "research_exemption", "genetic_data"],
  },
  { id: "penalties", fields: ["penalties_range"] },
];
