// What can be searched: the text fields and the search scopes.

const TEXT_FIELDS = [
  "country_name",
  "country_code",
  "law_name",
  "protection_type",
  "term_of_protection",
  "author_rights",
  "moral_rights",
  "orphan_works",
  "digital_protection",
  "fair_use_exceptions",
  "registration_required",
  "enforcement_body",
  "treaties_signatory",
  "notes",
];

export const SEARCH_SCOPES = [
  { id: "all", fields: TEXT_FIELDS },
  { id: "name", fields: ["country_name", "country_code", "law_name"] },
  {
    id: "rights",
    fields: ["author_rights", "moral_rights", "orphan_works", "fair_use_exceptions", "digital_protection"],
  },
  { id: "authority", fields: ["enforcement_body"] },
];
