// Row checks on dates: enactment, effective, last check and the pending change.
import { STALE_AFTER_DAYS, daysBetween, isRealDate } from "../../../../leyes-comunes/dataset-core.js";

export function checkLawDates(record, fail) {
  for (const field of ["enactment_date", "effective_date"]) {
    if (!isRealDate(record[field])) fail(`${field} must be a real YYYY-MM-DD date, got ${JSON.stringify(record[field])}`);
  }
  if (
    isRealDate(record.enactment_date) &&
    isRealDate(record.effective_date) &&
    record.effective_date < record.enactment_date
  ) {
    fail(`effective_date ${record.effective_date} is before enactment_date ${record.enactment_date}`);
  }
}

export function checkLastChecked(record, fail, warn, today) {
  if (record.last_checked && !isRealDate(record.last_checked)) {
    fail(`last_checked must be a real YYYY-MM-DD date, got ${JSON.stringify(record.last_checked)}`);
  }
  if (isRealDate(record.last_checked) && record.last_checked > today) {
    fail(`last_checked is in the future (${record.last_checked}); it would hide the row from the review reminder`);
  }
  if (!record.last_checked) {
    fail(`last_checked is required (data_status is ${record.data_status})`);
  }
  if (isRealDate(record.last_checked) && daysBetween(record.last_checked, today) > STALE_AFTER_DAYS) {
    warn(`${record.country_code} "${record.law_name}" was last checked on ${record.last_checked}: due for review`);
  }
}

export function checkPending(record, fail, warn, today) {
  if (record.pending_date && !isRealDate(record.pending_date)) {
    fail(`pending_date must be empty or a real YYYY-MM-DD date, got ${JSON.stringify(record.pending_date)}`);
  }
  if (record.pending_date && !record.pending_change) fail("pending_date is set but pending_change is empty");
  if (isRealDate(record.pending_date) && record.pending_date <= today) {
    warn(`${record.country_code} "${record.law_name}": the pending change was due on ${record.pending_date}; update the row`);
  }
}
