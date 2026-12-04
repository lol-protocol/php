// Shared by the apply-research tests: a sandbox copy of the data and the fixtures they use.
import { parse } from "csv-parse/sync";
import * as real from "../../scripts/lib/dataset.js";
import { makeSandbox } from "../../../leyes-comunes/tests/helpers/sandbox.js";
import { createApplyResearch } from "../../../leyes-comunes/apply-research-core.js";

/** A copy of the data in a temporary folder, so the test never touches the real CSVs. */
export function sandbox() {
  const { dir, master, dataset } = makeSandbox(real, "apply-research");
  return { dataset, master, run: createApplyResearch({ dataset, parse }) };
}
// The real data may hold rows checked today, so the tests date their own edits with today too.
export const TODAY = real.todayIso();
export const facts = (code, rows) => rows.map(([field, value, conf, source = "https://example.org/src"]) => ({ code, field, value, conf, source }));

export const NEW = [
  ["law_name", "Copyright Act 2001", "medium"],
  ["protection_type", "Copyright", "medium"],
  ["term_of_protection", "Author's life + 50 years", "medium"],
  ["enforcement_body", "Copyright Office (unknown acronym)", "low"],
  ["author_rights", "Economic rights", "low"],
  ["registration_required", "No", "medium"],
  ["linked_resources", "https://example.org/law", "medium"],
];
