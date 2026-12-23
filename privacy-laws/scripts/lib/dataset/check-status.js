// Row checks on how reliable a row says it is (the rules are shared; see leyes-comunes/js/dataset/check-reliability.js),
// and on the language.
import { createCheckStatus } from "../../../../leyes-comunes/js/dataset.js";
import { COLUMNS } from "./constants.js";

export const checkStatus = createCheckStatus({ columns: COLUMNS });

export function checkLanguage(record, fail) {
  if (!/^[A-Z][A-Za-z]+(\/[A-Z][A-Za-z]+)*$/.test(record.language)) {
    fail(`language must look like "English" or "French/German", got ${JSON.stringify(record.language)}`);
  }
}
