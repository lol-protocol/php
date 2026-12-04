// Row checks on how reliable a row says it is: data status, confidence, the "(unconfirmed)" mark, the language.
import { COLUMNS } from "./constants.js";
import { CONFIDENCE_LEVELS, DATA_STATUSES } from "../../../../leyes-comunes/dataset-core.js";

export function checkStatus(record, fail, warn) {
  if (!DATA_STATUSES.includes(record.data_status)) {
    fail(`data_status must be one of ${DATA_STATUSES.join("|")}, got ${JSON.stringify(record.data_status)}`);
  }
  if (record.confidence && !CONFIDENCE_LEVELS.includes(record.confidence)) {
    fail(`confidence must be empty or one of ${CONFIDENCE_LEVELS.join("|")}, got ${JSON.stringify(record.confidence)}`);
  }
  if (record.data_status !== "curated" && !record.confidence) {
    fail(`confidence is required when data_status is ${record.data_status}`);
  }
  // A row cannot claim "high" while one of its fields says it is not confirmed.
  if (record.confidence === "high") {
    const open = COLUMNS.filter((c) => /\(unconfirmed\)\s*$/i.test(record[c] ?? ""));
    if (open.length) warn(`${record.country_code} "${record.law_name}" has confidence high but ${open.join(", ")} ${open.length === 1 ? "is" : "are"} unconfirmed: lower the confidence or confirm the value`);
  }
}

export function checkLanguage(record, fail) {
  if (!/^[A-Z][A-Za-z]+(\/[A-Z][A-Za-z]+)*$/.test(record.language)) {
    fail(`language must look like "English" or "French/German", got ${JSON.stringify(record.language)}`);
  }
}
