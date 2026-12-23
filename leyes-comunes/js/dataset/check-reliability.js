// Row checks on how reliable a row says it is, on its dates of control and on its reference URL: the same in both modules.
import { STALE_AFTER_DAYS, CONFIDENCE_LEVELS, DATA_STATUSES } from "./names.js";
import { daysBetween, isHttpUrl, isPrivateHost, isRealDate, isUnconfirmed } from "./checks.js";

/** data_status and confidence; a row cannot claim "high" while one of its `columns` says it is not confirmed. */
export function createCheckStatus({ columns }) {
  return function checkStatus(record, fail, warn) {
    if (!DATA_STATUSES.includes(record.data_status)) {
      fail(`data_status must be one of ${DATA_STATUSES.join("|")}, got ${JSON.stringify(record.data_status)}`);
    }
    if (record.confidence && !CONFIDENCE_LEVELS.includes(record.confidence)) {
      fail(`confidence must be empty or one of ${CONFIDENCE_LEVELS.join("|")}, got ${JSON.stringify(record.confidence)}`);
    }
    if (record.data_status !== "curated" && !record.confidence) {
      fail(`confidence is required when data_status is ${record.data_status}`);
    }
    if (record.confidence !== "high") return;
    const open = columns.filter((c) => isUnconfirmed(record[c]));
    if (open.length) warn(`${record.country_code} "${record.law_name}" has confidence high but ${open.join(", ")} ${open.length === 1 ? "is" : "are"} unconfirmed: lower the confidence or confirm the value`);
  };
}

/** last_checked when it is there: a real date, not in the future, not too old. Whether it may be empty is each module's rule. */
export function checkLastCheckedDate(record, fail, warn, today) {
  if (!record.last_checked) return;
  if (!isRealDate(record.last_checked)) {
    fail(`last_checked must be a real YYYY-MM-DD date, got ${JSON.stringify(record.last_checked)}`);
  } else if (record.last_checked > today) {
    fail(`last_checked is in the future (${record.last_checked}); it would hide the row from the review reminder`);
  } else if (daysBetween(record.last_checked, today) > STALE_AFTER_DAYS) {
    warn(`${record.country_code} "${record.law_name}" was last checked on ${record.last_checked}: due for review`);
  }
}

/** The announced change and its date. */
export function checkPending(record, fail, warn, today) {
  if (record.pending_date && !isRealDate(record.pending_date)) {
    fail(`pending_date must be empty or a real YYYY-MM-DD date, got ${JSON.stringify(record.pending_date)}`);
  }
  if (record.pending_date && !record.pending_change) fail("pending_date is set but pending_change is empty");
  if (isRealDate(record.pending_date) && record.pending_date <= today) {
    warn(`${record.country_code} "${record.law_name}": the pending change was due on ${record.pending_date}; update the row`);
  }
}

/** The reference URL in `field`: http(s) and on the public web. */
export function checkReferenceUrl(record, field, fail) {
  if (!isHttpUrl(record[field])) {
    fail(`${field} must be an http(s) URL, got ${JSON.stringify(record[field])}`);
  } else if (isPrivateHost(record[field])) {
    fail(`${field} must point at the public web, not a local or private host: ${JSON.stringify(record[field])}`);
  }
}
