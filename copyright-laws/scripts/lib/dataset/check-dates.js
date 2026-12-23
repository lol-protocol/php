// Row check on the last check: whether a row may lack it (the date itself is checked in leyes-comunes/js/dataset/check-reliability.js).
import { checkLastCheckedDate } from "../../../../leyes-comunes/js/dataset.js";

export function checkLastChecked(record, fail, warn, today) {
  checkLastCheckedDate(record, fail, warn, today);
  if (record.data_status !== "curated" && !record.last_checked) {
    fail(`last_checked is required when data_status is ${record.data_status}`);
  }
  if (record.data_status === "curated" && !record.last_checked) {
    warn(`${record.country_code} "${record.law_name}" is curated and has never been checked: add last_checked once its sources are verified`);
  }
}
