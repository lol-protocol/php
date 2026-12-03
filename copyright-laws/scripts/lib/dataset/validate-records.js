// Checks of the master CSV: the header, then every row (the checks themselves are in check-*.js).
import { COLUMNS } from "./constants.js";
import { todayIso } from "../../../../leyes-comunes/dataset-core.js";
import { checkLastChecked, checkPending } from "./check-dates.js";
import { checkIdentity } from "./check-identity.js";
import { checkLinkedResources, checkStatus } from "./check-status.js";
import { checkProtection, checkTreaties } from "./check-treaties.js";

export function validateRecords(records, header = COLUMNS, { today = todayIso() } = {}) {
  const errors = [];
  const warnings = [];

  if (header.join(",") !== COLUMNS.join(",")) {
    errors.push(`header must be exactly: ${COLUMNS.join(",")}`);
    return { errors, warnings };
  }

  const shared = { countries: new Map(), seen: new Set() };
  records.forEach((record, index) => {
    const line = index + 2;
    const fail = (message) => errors.push(`line ${line}: ${message}`);
    const warn = (message) => warnings.push(`line ${line}: ${message}`);

    checkIdentity(record, fail, shared);
    checkProtection(record, fail);
    checkTreaties(record, fail);
    checkStatus(record, fail, warn);
    checkLastChecked(record, fail, warn, today);
    checkLinkedResources(record, fail);
    checkPending(record, fail, warn, today);
  });

  return { errors, warnings };
}
