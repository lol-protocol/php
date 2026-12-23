// Records where a value came from in the sources table (a new entry, or replacing the one of that field).
import { findSourceIndex, isContentField, isHttpUrl, sourceLawName } from "../dataset.js";
import { RANK } from "./read.js";

export function makeUpsertSource({ records, side, today, COLUMNS, META_FIELDS }) {
  /** Returns whether the table changed. With `keepStronger`, a better source than the new one stays. */
  return (law, field, fact, { keepStronger = false } = {}) => {
    if (!isHttpUrl(fact.source) || !isContentField(field, { columns: COLUMNS, metaFields: META_FIELDS })) return false;
    const index = findSourceIndex(side.rows, records, law, field);
    const entry = { country_code: law.country_code, law_name: side.rows[index]?.law_name ?? sourceLawName(records, law), field, url: fact.source, confidence: fact.conf, checked: today };
    const old = side.rows[index];
    if (old && keepStronger && (RANK[old.confidence] ?? 0) > RANK[fact.conf]) return false;
    if (old && old.url === entry.url && old.confidence === entry.confidence && old.checked === today) return false;
    if (index >= 0) side.rows[index] = entry;
    else side.rows.push(entry);
    return true;
  };
}
