// Checks of field_sources.csv against the master CSV. The columns and the unit's name ("country" | "jurisdiction")
// are the module's own and are passed in.
import { CONFIDENCE_LEVELS, SOURCES_FILE, SOURCE_COLUMNS, isContentField } from "./names.js";
import { headerProblem, isNotSpecified, isPublicUrl, isRealDate, isUnconfirmed, todayIso } from "./checks.js";
import { findLaw } from "./find-law.js";

export function createValidateSources({ columns: COLUMNS, metaFields: META_FIELDS, translatedFields, unit }) {
  return function validateSources(sources, records, header = SOURCE_COLUMNS) {
    const errors = [];
    const problem = headerProblem(header, SOURCE_COLUMNS, SOURCES_FILE);
    if (problem) return [problem];
    const seen = new Set();
    sources.forEach((s, index) => {
      const fail = (message) => errors.push(`${SOURCES_FILE} line ${index + 2}: ${message}`);
      const law = findLaw(records, s.country_code, s.law_name);
      if (!law) fail(`no law ${s.country_code} ${JSON.stringify(s.law_name)} in the master CSV${s.law_name ? "" : ` (law_name is required when the ${unit} has several laws)`}`);
      if (!isContentField(s.field, { columns: COLUMNS, metaFields: META_FIELDS })) fail(`field must be a content column, got ${JSON.stringify(s.field)}`);
      if (!isPublicUrl(s.url)) fail(`url must be a public http(s) URL, got ${JSON.stringify(s.url)}`);
      if (s.confidence && !CONFIDENCE_LEVELS.includes(s.confidence)) fail(`confidence must be empty or one of ${CONFIDENCE_LEVELS.join("|")}`);
      if (!isRealDate(s.checked)) fail(`checked must be a real YYYY-MM-DD date, got ${JSON.stringify(s.checked)}`);
      else if (s.checked > todayIso()) fail(`checked is in the future (${s.checked})`);
      // The "(unconfirmed)" mark in the text and the source's confidence say the same thing: they cannot disagree.
      if (law && COLUMNS.includes(s.field) && isUnconfirmed(law[s.field]) && (s.confidence === "medium" || s.confidence === "high")) {
        fail(`${s.country_code} ${s.field} ends in "(unconfirmed)" but its source says confidence ${s.confidence}: fix the text or the confidence`);
      }
      if (law && s.confidence === "low" && translatedFields.includes(s.field) && law[s.field] && !isNotSpecified(law[s.field]) && !isUnconfirmed(law[s.field])) {
        fail(`${s.country_code} ${s.field} has a source of confidence low but does not end in "(unconfirmed)": add the mark or fix the confidence`);
      }
      const key = `${s.country_code}|${law?.law_name ?? s.law_name}|${s.field}`;
      if (seen.has(key)) fail(`second source for ${s.country_code} ${s.field}`);
      seen.add(key);
    });
    return errors;
  };
}
