// Row checks on dates: enactment, effective, last check (the shared rules are in leyes-comunes/js/dataset/check-reliability.js).
import { checkLastCheckedDate, isRealDate } from "../../../../leyes-comunes/js/dataset.js";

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
  checkLastCheckedDate(record, fail, warn, today);
  if (!record.last_checked) {
    fail(`last_checked is required (data_status is ${record.data_status})`);
  }
}
