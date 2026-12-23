// This module's sandbox and sample law for the apply-research tests (leyes-comunes/tests/helpers/apply-research-env.js).
import { parse } from "csv-parse/sync";
import * as real from "../../scripts/lib/dataset.js";
import { createApplyResearchEnv } from "../../../leyes-comunes/tests/helpers/apply-research-env.js";

const NEW = [
  ["law_name", "Data Protection Act 2001", "medium"],
  ["jurisdiction", "Data Protection Office", "medium"],
  ["enactment_date", "2001-03-04", "medium"],
  ["effective_date", "2001-09-01", "medium"],
  ["enforcement_authority", "Data Protection Office (unknown acronym)", "low"],
  ["website_url", "https://example.org/law", "medium"],
  ["language", "English", "medium"],
  ["retention_period", "Five years (art. 9)", "low"],
];
const samples = {
  plain: { field: "enactment_date", value: "2001-03-04" },
  weak: { field: "retention_period", value: "Five years (art. 9)" },
  weakName: { field: "enforcement_authority", value: "Data Protection Office (unknown acronym)" },
  invalid: { field: "enactment_date", value: "last spring" },
};

export const env = createApplyResearchEnv({ real, parse, NEW, samples });
