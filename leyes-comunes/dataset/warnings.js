// Finding a law, and the warnings about sources older or newer than their row.
import { isRealDate } from "./checks.js";

/** The row a side-file entry belongs to: same law name, or the only law of the country when law_name is empty. */
export function findLaw(records, code, lawName) {
  const laws = records.filter((r) => r.country_code === code);
  if (lawName) return laws.find((r) => r.law_name === lawName) ?? null;
  return laws.length === 1 ? laws[0] : null;
}

export function newerSourceWarnings(sources, records) {
  const warnings = [];
  for (const s of sources) {
    const law = findLaw(records, s.country_code, s.law_name);
    if (law?.last_checked && isRealDate(s.checked) && s.checked > law.last_checked) {
      warnings.push(`${law.country_code} "${law.law_name}" ${s.field}: its source was checked on ${s.checked}, after the row's last_checked (${law.last_checked}); bring last_checked up to date`);
    }
  }
  return warnings;
}

export function staleSourceWarnings(sources, records, changes) {
  const warnings = [];
  for (const s of sources) {
    const law = findLaw(records, s.country_code, s.law_name);
    if (!law || !isRealDate(s.checked)) continue;
    const later = changes
      .filter((c) => c.country_code === law.country_code && c.law_name === law.law_name && c.field === s.field && c.date > s.checked)
      .map((c) => c.date)
      .sort()
      .pop();
    if (later) warnings.push(`${law.country_code} "${law.law_name}" ${s.field}: changed on ${later}, but its source was last checked on ${s.checked}`);
  }
  return warnings;
}
