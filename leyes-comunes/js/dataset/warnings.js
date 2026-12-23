// The warnings about sources older or newer than their row.
import { isRealDate } from "./checks.js";
import { findLaw } from "./find-law.js";

/** What `about(law, source)` says, if anything, of each source whose law is known and whose date is a real one. */
const warningsOf = (sources, records, about) =>
  sources
    .filter((s) => isRealDate(s.checked))
    .flatMap((s) => {
      const law = findLaw(records, s.country_code, s.law_name);
      const warning = law && about(law, s);
      return warning ? [`${law.country_code} "${law.law_name}" ${s.field}: ${warning}`] : [];
    });

export const newerSourceWarnings = (sources, records) =>
  warningsOf(sources, records, ({ last_checked: row }, { checked }) =>
    row && checked > row && `its source was checked on ${checked}, after the row's last_checked (${row}); bring last_checked up to date`
  );

export const staleSourceWarnings = (sources, records, changes) =>
  warningsOf(sources, records, (law, { field, checked }) => {
    const later = changes
      .filter((c) => c.country_code === law.country_code && c.law_name === law.law_name && c.field === field && c.date > checked)
      .map((c) => c.date)
      .sort()
      .pop();
    return later && `changed on ${later}, but its source was last checked on ${checked}`;
  });
