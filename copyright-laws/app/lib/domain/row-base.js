// Derived fields every row has, and when a row is due for review.
import { DETAIL_FIELDS } from "./fields.js";
import { MEMBERSHIP } from "./module.js";

// A row whose last check is older than this is shown as due for review.
export const STALE_AFTER_DAYS = 365;

export const todayIso = () => new Date().toISOString().slice(0, 10);

export const isReviewDue = (lastChecked, today) =>
  Boolean(lastChecked) && (Date.parse(`${today}T00:00:00Z`) - Date.parse(`${lastChecked}T00:00:00Z`)) / 86_400_000 > STALE_AFTER_DAYS;

/** "a / b/" → ["a", "b"]. */
export const splitList = (value) =>
  value
    ? value
        .split("/")
        .map((s) => s.trim())
        .filter(Boolean)
    : [];

const isBlank = (value) => /^(not specified|—|-)?$/i.test(String(value ?? "").trim());

export function enrichBase(row, today = todayIso()) {
  const { order, columns, lists } = MEMBERSHIP;
  row[lists.yes] = splitList(row[columns.yes]);
  row[lists.no] = splitList(row[columns.no]);
  // Neither confirmed nor ruled out.
  row[lists.unconfirmed] = order.filter((x) => !row[lists.yes].includes(x) && !row[lists.no].includes(x));
  row.sources ??= {};
  row.changes ??= [];
  row.flags = [row.pending_change ? "pending" : null, isReviewDue(row.last_checked, today) ? "review" : null].filter(Boolean);
  // How much of the record is filled in, and how much of that has a source.
  row.fieldsTotal = DETAIL_FIELDS.length;
  row.fieldsFilled = DETAIL_FIELDS.filter((f) => !isBlank(row[f])).length;
  row.fieldsSourced = DETAIL_FIELDS.filter((f) => row.sources[f] && !isBlank(row[f])).length;
  return row;
}
