// The checks of the master CSV: the header, then every row. A module gives its columns and the checks of its own fields.
import { createCheckIdentity } from "./check-identity.js";
import { headerProblem, todayIso } from "./checks.js";
import { checkLastCheckedDate, checkPending, createCheckStatus } from "./check-reliability.js";

/** Whether a row may lack last_checked: never, or (`curatedMayBeUnchecked`) with a warning when it is curated. */
const createCheckLastChecked = ({ curatedMayBeUnchecked }) => (record, fail, warn, { today }) => {
  if (record.last_checked) checkLastCheckedDate(record, fail, warn, today);
  else if (curatedMayBeUnchecked && record.data_status === "curated") {
    warn(`${record.country_code} "${record.law_name}" is curated and has never been checked: add last_checked once its sources are verified`);
  } else fail(`last_checked is required (data_status is ${record.data_status})`);
};

/**
 * @param {object} cfg
 * @param {Array<(record: object, fail: Function, warn: Function, context: object) => void>} cfg.checks the module's own row checks
 * @param {boolean} [cfg.curatedMayBeUnchecked] see createCheckLastChecked
 */
export function createValidateRecords({ columns, regions, requiredFields, checks, curatedMayBeUnchecked }) {
  const all = [
    createCheckIdentity({ columns, regions, requiredFields }),
    ...checks,
    createCheckStatus({ columns }),
    createCheckLastChecked({ curatedMayBeUnchecked }),
    (record, fail, warn, { today }) => checkPending(record, fail, warn, today),
  ];
  return function validateRecords(records, header = columns, { today = todayIso() } = {}) {
    const errors = [];
    const warnings = [];
    const problem = headerProblem(header, columns);
    if (problem) return { errors: [problem], warnings };

    const context = { today, countries: new Map(), seen: new Set() };
    records.forEach((record, index) => {
      const fail = (message) => errors.push(`line ${index + 2}: ${message}`);
      const warn = (message) => warnings.push(`line ${index + 2}: ${message}`);
      for (const check of all) check(record, fail, warn, context);
    });
    return { errors, warnings };
  };
}
