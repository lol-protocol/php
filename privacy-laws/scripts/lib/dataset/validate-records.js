// Checks of the master CSV: the header, then every row (the checks themselves are in check-*.js).
import { COLUMNS } from "./constants.js";
import { todayIso } from "../../../../leyes-comunes/dataset-core.js";
import { checkLastChecked, checkLawDates, checkPending } from "./check-dates.js";
import { checkFrameworks, checkWebsite } from "./check-frameworks.js";
import { checkIdentity } from "./check-identity.js";
import { checkLanguage, checkStatus } from "./check-status.js";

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
    checkLawDates(record, fail);
    checkWebsite(record, fail);
    checkFrameworks(record, fail);
    checkStatus(record, fail, warn);
    checkLastChecked(record, fail, warn, today);
    checkPending(record, fail, warn, today);
    checkLanguage(record, fail);
  });

  return { errors, warnings };
}
