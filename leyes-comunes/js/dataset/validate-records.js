// The checks of the master CSV: the header, then every row. A module gives its columns and the checks of its own fields.
import { createCheckIdentity } from "./check-identity.js";
import { headerProblem, todayIso } from "./checks.js";
import { checkPending, createCheckLastChecked, createCheckStatus } from "./row-checks.js";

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
    checkPending,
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
