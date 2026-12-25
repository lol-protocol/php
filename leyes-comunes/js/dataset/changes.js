// The change history (changes.csv): checking it, and working it out from two versions of the master CSV.
import { CHANGES_FILE, CHANGE_COLUMNS, ROW_CHANGE, isContentField } from "./names.js";
import { headerProblem, isRealDate, todayIso } from "./checks.js";

export function makeChanges({ columns, metaFields }) {
  function validateChanges(changes, header = CHANGE_COLUMNS) {
    const errors = [];
    const problem = headerProblem(header, CHANGE_COLUMNS, CHANGES_FILE);
    if (problem) return [problem];
    changes.forEach((c, index) => {
      const fail = (message) => errors.push(`${CHANGES_FILE} line ${index + 2}: ${message}`);
      if (!isRealDate(c.date)) fail(`date must be a real YYYY-MM-DD date, got ${JSON.stringify(c.date)}`);
      else if (c.date > todayIso()) fail(`date is in the future (${c.date})`);
      if (!/^[A-Z]{2}$/.test(c.country_code)) fail(`country_code must be 2 uppercase letters, got ${JSON.stringify(c.country_code)}`);
      if (!c.law_name) fail("law_name is required");
      if (c.field !== ROW_CHANGE && !columns.includes(c.field)) fail(`field must be a column or "${ROW_CHANGE}", got ${JSON.stringify(c.field)}`);
    });
    return errors;
  }

  /**
   * What changed between two versions of the master CSV, as change-history entries.
   * Rows are matched by country + law name; a country with one unmatched row on each side is a rename.
   * Columns missing from either version (added or dropped since) and bookkeeping columns are left out.
   */
  function diffRecords(before, after, date) {
    const entries = [];
    const key = (r) => `${r.country_code}|${r.law_name}`;
    const beforeByKey = new Map(before.map((r) => [key(r), r]));
    const afterKeys = new Set(after.map(key));
    const pairs = [];
    const added = [];
    for (const row of after) {
      const old = beforeByKey.get(key(row));
      if (old) pairs.push([old, row]);
      else added.push(row);
    }
    const removed = before.filter((r) => !afterKeys.has(key(r)));
    for (const row of [...added]) {
      const sameCountryAdded = added.filter((r) => r.country_code === row.country_code);
      const sameCountryRemoved = removed.filter((r) => r.country_code === row.country_code);
      if (sameCountryAdded.length === 1 && sameCountryRemoved.length === 1) {
        pairs.push([sameCountryRemoved[0], row]);
        added.splice(added.indexOf(row), 1);
        removed.splice(removed.indexOf(sameCountryRemoved[0]), 1);
      }
    }
    const fields = columns.filter((c) => isContentField(c, { columns, metaFields }));
    for (const [old, row] of pairs) {
      for (const field of fields) {
        if (!(field in old) || !(field in row) || old[field] === row[field]) continue;
        entries.push({ date, country_code: row.country_code, law_name: row.law_name, field, old_value: old[field], new_value: row[field] });
      }
    }
    for (const row of added) entries.push({ date, country_code: row.country_code, law_name: row.law_name, field: ROW_CHANGE, old_value: "", new_value: "added" });
    for (const row of removed) entries.push({ date, country_code: row.country_code, law_name: row.law_name, field: ROW_CHANGE, old_value: "", new_value: "removed" });
    return entries;
  }

  return { validateChanges, diffRecords };
}
