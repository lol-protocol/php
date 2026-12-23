// Derived fields of a privacy law: the ones every row has (row-base.js), its year and its languages.
import { enrichBase, splitList } from "./row-base.js";

export function enrichRow(row, today) {
  row.effectiveYear = Number(row.effective_date.slice(0, 4));
  row.languages = splitList(row.language);
  return enrichBase(row, today);
}
