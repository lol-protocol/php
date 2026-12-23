// A law with its field sources and its change history attached.
import { byText } from "./checks.js";
import { findLaw } from "./find-law.js";

export function withSideData(records, sources = [], changes = []) {
  return records.map((record) => {
    const own = (entry) => findLaw(records, entry.country_code, entry.law_name) === record;
    const law = { ...record, sources: {}, changes: [] };
    for (const s of sources.filter(own)) law.sources[s.field] = { url: s.url, confidence: s.confidence, checked: s.checked };
    law.changes = changes
      .filter((c) => c.country_code === record.country_code && c.law_name === record.law_name)
      .map((c) => ({ date: c.date, field: c.field, from: c.old_value, to: c.new_value }))
      .reverse() // the file is in recording order: on the same day, the later entry comes first
      .sort((a, b) => byText(b.date, a.date));
    return law;
  });
}
