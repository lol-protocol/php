// Row checks on the fields only the copyright laws have: the protection and its term, registration, treaties, the source.
import { checkReferenceUrl, createCheckMemberships } from "../../../../leyes-comunes/js/dataset.js";
import { PROTECTION_TYPES, TREATIES } from "./constants.js";

export function checkProtection(record, fail) {
  if (!PROTECTION_TYPES.includes(record.protection_type)) {
    fail(`protection_type must be one of ${PROTECTION_TYPES.join("|")}, got ${JSON.stringify(record.protection_type)}`);
  }
  if (!/\d/.test(record.term_of_protection)) {
    fail(`term_of_protection should state a number of years, got ${JSON.stringify(record.term_of_protection)}`);
  }
  if (!/^(Yes|No|Not specified)( \(.+\))?$/.test(record.registration_required)) {
    fail(`registration_required must be "Yes", "No" or "Not specified" (optionally followed by a note), got ${JSON.stringify(record.registration_required)}`);
  }
}

// Three states per treaty (see leyes-comunes/js/dataset/check-memberships.js).
export const checkTreaties = createCheckMemberships({ noun: "treaty", known: TREATIES, yesField: "treaties_signatory", noField: "treaties_not_party" });

export function checkLinkedResources(record, fail) {
  if (record.linked_resources) checkReferenceUrl(record, "linked_resources", fail);
  else fail("linked_resources is required: every row needs the source it comes from");
}
