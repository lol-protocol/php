// Row checks on how reliable a row says it is, and on the source it must carry.
import { COLUMNS } from "./constants.js";
import { CONFIDENCE_LEVELS, DATA_STATUSES, isHttpUrl, isPrivateHost } from "../../../../leyes-comunes/dataset-core.js";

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

export function checkLinkedResources(record, fail) {
  if (!record.linked_resources) {
    fail("linked_resources is required: every row needs the source it comes from");
  }
  if (record.linked_resources && !isHttpUrl(record.linked_resources)) {
    fail(`linked_resources must be an http(s) URL, got ${JSON.stringify(record.linked_resources)}`);
  }
  if (record.linked_resources && isHttpUrl(record.linked_resources) && isPrivateHost(record.linked_resources)) {
    fail(`linked_resources must point at the public web, not a local or private host: ${JSON.stringify(record.linked_resources)}`);
  }
}
