// Records where a value came from in the sources table (a new entry, or replacing the one of that field).
import { findSourceIndex, isContentField, isHttpUrl, setSource } from "../dataset.js";
import { RANK } from "./read.js";

export function makeUpsertSource({ records, side, today, COLUMNS, META_FIELDS }) {
  /** Returns whether the table changed. With `keepStronger`, a better source than the new one stays. */
  return (law, field, fact, { keepStronger = false } = {}) => {
    if (!isHttpUrl(fact.source) || !isContentField(field, { columns: COLUMNS, metaFields: META_FIELDS })) return false;
    const old = side.rows[findSourceIndex(side.rows, records, law, field)];
    if (old && keepStronger && (RANK[old.confidence] ?? 0) > RANK[fact.conf]) return false;
    if (old && old.url === fact.source && old.confidence === fact.conf && old.checked === today) return false;
    setSource(side.rows, records, law, { field, url: fact.source, confidence: fact.conf, checked: today });
    return true;
  };
}
