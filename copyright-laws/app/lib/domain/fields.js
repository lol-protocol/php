// Which fields the comparison, the card and the change history show, and how they are labelled.

export const COMPARE_CRITERIA = [
  "protection_type",
  "term_of_protection",
  "author_rights",
  "moral_rights",
  "orphan_works",
  "digital_protection",
  "fair_use_exceptions",
  "registration_required",
  "treaties_signatory",
  "treaties_not_party",
  "notes",
];

// Every content field of a law, in the order the jurisdiction card lists them.
export const DETAIL_FIELDS = [
  "enforcement_body",
  ...COMPARE_CRITERIA.filter((f) => !f.startsWith("treaties") && f !== "notes"),
];

// Labels for any column (the change history can name any of them).
export const FIELD_LABEL_KEYS = { law_name: "table.law", enforcement_body: "compare.enforcement_body", linked_resources: "table.reference", notes: "card.notes" };
