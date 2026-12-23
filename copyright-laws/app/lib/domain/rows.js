// Derived fields of a row, and when a row is due for review.
import { DETAIL_FIELDS } from "./fields.js";
import { TREATY_ORDER } from "./orders.js";
import { parseLifeTerm, termBucket } from "./term.js";

// A row whose last check is older than this is shown as due for review.
export const STALE_AFTER_DAYS = 365;

export const todayIso = () => new Date().toISOString().slice(0, 10);

export const isReviewDue = (lastChecked, today) =>
  Boolean(lastChecked) && (Date.parse(`${today}T00:00:00Z`) - Date.parse(`${lastChecked}T00:00:00Z`)) / 86_400_000 > STALE_AFTER_DAYS;

const splitList = (value) =>
  value
    ? value
        .split("/")
        .map((s) => s.trim())
        .filter(Boolean)
    : [];

const isBlank = (value) => /^(not specified|—|-)?$/i.test(String(value ?? "").trim());

export function enrichRow(row, today = todayIso()) {
  row.treaties = splitList(row.treaties_signatory);
  row.treatiesNot = splitList(row.treaties_not_party);
  // Neither confirmed nor ruled out.
  row.treatiesUnconfirmed = TREATY_ORDER.filter((t) => !row.treaties.includes(t) && !row.treatiesNot.includes(t));
  row.sources ??= {};
  row.changes ??= [];
  row.flags = [row.pending_change ? "pending" : null, isReviewDue(row.last_checked, today) ? "review" : null].filter(Boolean);
  // How much of the record is filled in, and how much of that has a source.
  row.fieldsTotal = DETAIL_FIELDS.length;
  row.fieldsFilled = DETAIL_FIELDS.filter((f) => !isBlank(row[f])).length;
  row.fieldsSourced = DETAIL_FIELDS.filter((f) => row.sources[f] && !isBlank(row[f])).length;
  row.termYears = parseLifeTerm(row.term_of_protection);
  row.termBucket = termBucket(row.termYears);
  return row;
}
