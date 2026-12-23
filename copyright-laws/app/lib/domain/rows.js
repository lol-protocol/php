// Derived fields of a copyright law: the ones every row has (row-base.js) and its term of protection.
import { enrichBase } from "./row-base.js";
import { parseLifeTerm, termBucket } from "./term.js";

export function enrichRow(row, today) {
  row.termYears = parseLifeTerm(row.term_of_protection);
  row.termBucket = termBucket(row.termYears);
  return enrichBase(row, today);
}
