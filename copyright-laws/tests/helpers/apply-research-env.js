// This module's sandbox and sample law for the apply-research tests (leyes-comunes/tests/helpers/apply-research-env.js).
import { parse } from "csv-parse/sync";
import * as real from "../../scripts/lib/dataset.js";
import { createApplyResearchEnv } from "../../../leyes-comunes/tests/helpers/apply-research-env.js";

const NEW = [
  ["law_name", "Copyright Act 2001", "medium"],
  ["protection_type", "Copyright", "medium"],
  ["term_of_protection", "Author's life + 50 years", "medium"],
  ["enforcement_body", "Copyright Office (unknown acronym)", "low"],
  ["author_rights", "Economic rights", "low"],
  ["registration_required", "No", "medium"],
  ["linked_resources", "https://example.org/law", "medium"],
];
const samples = {
  plain: { field: "term_of_protection", value: "Author's life + 50 years" },
  weak: { field: "author_rights", value: "Economic rights" },
  weakName: { field: "enforcement_body", value: "Copyright Office (unknown acronym)" },
  invalid: { field: "registration_required", value: "maybe" },
};

export const env = createApplyResearchEnv({ real, parse, NEW, samples });
