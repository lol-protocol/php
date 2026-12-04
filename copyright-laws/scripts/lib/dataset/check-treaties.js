// Row checks on the kind of protection, its term, the treaties (three states per treaty) and registration.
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

export function checkTreaties(record, fail) {
  if (record.treaties_signatory) {
    const listed = record.treaties_signatory.split("/");
    for (const treaty of listed) {
      if (!TREATIES.includes(treaty)) {
        fail(`unknown treaty ${JSON.stringify(treaty)} (allowed: ${TREATIES.join(", ")})`);
      }
    }
    if (new Set(listed).size !== listed.length) fail(`treaties_signatory lists the same treaty twice: ${record.treaties_signatory}`);
  }
  // Three states per treaty: listed in treaties_signatory (party), in treaties_not_party (confirmed not a party), or in neither (not confirmed).
  if (record.treaties_not_party) {
    const listed = record.treaties_not_party.split("/");
    for (const treaty of listed) {
      if (!TREATIES.includes(treaty)) fail(`unknown treaty ${JSON.stringify(treaty)} in treaties_not_party (allowed: ${TREATIES.join(", ")})`);
    }
    if (new Set(listed).size !== listed.length) fail(`treaties_not_party lists the same treaty twice: ${record.treaties_not_party}`);
    const both = listed.filter((t) => (record.treaties_signatory || "").split("/").includes(t));
    if (both.length) fail(`${both.join(", ")} is listed both as party and as not a party`);
  }
}
