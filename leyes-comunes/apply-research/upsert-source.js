// Records where a value came from in the sources table (a new entry, or replacing the one of that field).
import { isHttpUrl } from "../dataset-core.js";

export function makeUpsertSource({ records, side, today }) {
  return (law, field, fact) => {
    if (!isHttpUrl(fact.source)) return;
    const named = records.filter((r) => r.country_code === law.country_code).length > 1;
    const index = side.rows.findIndex((s) => s.country_code === law.country_code && s.field === field && (!named || s.law_name === law.law_name));
    const entry = { country_code: law.country_code, law_name: index >= 0 ? side.rows[index].law_name : named ? law.law_name : "", field, url: fact.source, confidence: fact.conf, checked: today };
    if (index >= 0) side.rows[index] = entry;
    else side.rows.push(entry);
  };
}
