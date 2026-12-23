// Row checks on the fields only the privacy laws have: their dates, website, frameworks and language.
import { checkPublicUrl, checkThreeStates, isRealDate } from "../../../../leyes-comunes/js/dataset.js";
import { FRAMEWORKS } from "./constants.js";

export function checkLawDates(record, fail) {
  const { enactment_date: enacted, effective_date: effective } = record;
  for (const field of ["enactment_date", "effective_date"]) {
    if (!isRealDate(record[field])) fail(`${field} must be a real YYYY-MM-DD date, got ${JSON.stringify(record[field])}`);
  }
  if (isRealDate(enacted) && isRealDate(effective) && effective < enacted) {
    fail(`effective_date ${effective} is before enactment_date ${enacted}`);
  }
}

export const checkWebsite = (record, fail) => checkPublicUrl(record, "website_url", fail);

export const checkFrameworks = (record, fail) =>
  checkThreeStates(record, { yes: "frameworks", no: "frameworks_not", allowed: FRAMEWORKS, noun: "framework" }, fail);

export function checkLanguage(record, fail) {
  if (!/^[A-Z][A-Za-z]+(\/[A-Z][A-Za-z]+)*$/.test(record.language)) {
    fail(`language must look like "English" or "French/German", got ${JSON.stringify(record.language)}`);
  }
}
