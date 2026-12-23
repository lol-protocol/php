// The countries that still have unconfirmed values, and what each of them needs checked.
import { isUnconfirmed, stripUnconfirmed } from "../dataset.js";

/**
 * The countries that still have values marked unconfirmed: `{ code, values: [{ law, field, current }] }`, most values first.
 * With `curated`, the rows that were never checked (no last_checked) bring their descriptive values too, marked or not.
 */
export function planVerification({ dataset, skip = [], only = [], limit = Infinity, curated = false }) {
  const { COLUMNS, MASTER_CSV, TRANSLATED_FIELDS, loadMaster } = dataset;
  const { records } = loadMaster(MASTER_CSV);
  const byCountry = new Map();
  for (const record of records) {
    const code = record.country_code.toLowerCase();
    if (skip.includes(code) || (only.length && !only.includes(code))) continue;
    for (const field of COLUMNS) {
      const value = record[field] ?? "";
      const neverChecked = curated && !(record.last_checked ?? "").trim() && TRANSLATED_FIELDS.includes(field) && value.trim() && !/^not specified$/i.test(value.trim());
      if (isUnconfirmed(value) || neverChecked) {
        if (!byCountry.has(code)) byCountry.set(code, []);
        byCountry.get(code).push({ law: record.law_name, field, current: stripUnconfirmed(value) });
      }
    }
  }
  return [...byCountry]
    .map(([code, values]) => ({ code, values }))
    .sort((a, b) => b.values.length - a.values.length || a.code.localeCompare(b.code))
    .slice(0, limit);
}
