// Row checks both modules make: how reliable a row says it is, when it was last checked, the pending change, public URLs
// and the pairs of columns with three states per value. Each check is `(record, fail, warn, { today, … })`.
import { daysBetween, isHttpUrl, isPrivateHost, isRealDate, isUnconfirmed } from "./checks.js";
import { CONFIDENCE_LEVELS, DATA_STATUSES, STALE_AFTER_DAYS } from "./names.js";

const lawLabel = (record) => `${record.country_code} "${record.law_name}"`;

export const createCheckStatus = ({ columns }) =>
  function checkStatus(record, fail, warn) {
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
      const open = columns.filter((c) => isUnconfirmed(record[c]));
      if (open.length) warn(`${lawLabel(record)} has confidence high but ${open.join(", ")} ${open.length === 1 ? "is" : "are"} unconfirmed: lower the confidence or confirm the value`);
    }
  };

/** `curatedMayBeUnchecked`: whether a curated row without last_checked is only a warning. */
export const createCheckLastChecked = ({ curatedMayBeUnchecked = false } = {}) =>
  function checkLastChecked(record, fail, warn, { today }) {
    const checked = record.last_checked;
    if (!checked) {
      if (curatedMayBeUnchecked && record.data_status === "curated") {
        warn(`${lawLabel(record)} is curated and has never been checked: add last_checked once its sources are verified`);
      } else {
        fail(`last_checked is required (data_status is ${record.data_status})`);
      }
    } else if (!isRealDate(checked)) {
      fail(`last_checked must be a real YYYY-MM-DD date, got ${JSON.stringify(checked)}`);
    } else if (checked > today) {
      fail(`last_checked is in the future (${checked}); it would hide the row from the review reminder`);
    } else if (daysBetween(checked, today) > STALE_AFTER_DAYS) {
      warn(`${lawLabel(record)} was last checked on ${checked}: due for review`);
    }
  };

export function checkPending(record, fail, warn, { today }) {
  const date = record.pending_date;
  if (date && !record.pending_change) fail("pending_date is set but pending_change is empty");
  if (date && !isRealDate(date)) fail(`pending_date must be empty or a real YYYY-MM-DD date, got ${JSON.stringify(date)}`);
  else if (date && date <= today) warn(`${lawLabel(record)}: the pending change was due on ${date}; update the row`);
}

/** The reference URL of a row: http(s), and on the public web. */
export function checkPublicUrl(record, field, fail) {
  const url = record[field];
  if (!isHttpUrl(url)) fail(`${field} must be an http(s) URL, got ${JSON.stringify(url)}`);
  else if (isPrivateHost(url)) fail(`${field} must point at the public web, not a local or private host: ${JSON.stringify(url)}`);
}

/**
 * Two "/"-separated columns that give each value three states: in `yes` (takes part), in `no` (confirmed that it does
 * not) or in neither (not confirmed). `noun` is what one value is called ("treaty", "framework").
 */
export function checkThreeStates(record, { yes, no, allowed, noun }, fail) {
  const listed = (field) => (record[field] ? record[field].split("/") : []);
  for (const field of [yes, no]) {
    for (const value of listed(field)) {
      if (!allowed.includes(value)) fail(`unknown ${noun} ${JSON.stringify(value)} in ${field} (allowed: ${allowed.join(", ")})`);
    }
    if (new Set(listed(field)).size !== listed(field).length) fail(`${field} lists the same ${noun} twice: ${record[field]}`);
  }
  const both = listed(no).filter((value) => listed(yes).includes(value));
  if (both.length) fail(`${both.join(", ")} is listed both in ${yes} and in ${no}`);
}
