// A country that already has a law: patch its empty or different cells, and record the source of the ones a text confirms.
import { stripUnconfirmed } from "../dataset.js";

export function patchLaw(place, laws, { COLUMNS, mark, upsertSource, report, today }) {
  const wanted = place.facts.get("law_name")?.value;
  const law = wanted ? laws.find((l) => l.law_name === wanted) : laws.length === 1 ? laws[0] : null;
  if (!law) {
    report.skipped.push({ code: place.code, why: wanted ? `no law named "${wanted}"` : "several laws and no law_name row" });
    return;
  }
  const changed = [];
  for (const [field, fact] of place.facts) {
    if (field === "law_name" || !COLUMNS.includes(field) || field === "country_code") continue;
    const text = mark(field, fact.value, fact.conf);
    const same = law[field] === text;
    // A weak source that agrees with a value already confirmed must not mark it "(unconfirmed)" again.
    if (!same && fact.conf === "low" && law[field] === stripUnconfirmed(text)) continue;
    if (!upsertSource(law, field, fact, { keepStronger: same }) && same) continue;
    law[field] = text;
    law.last_checked = today;
    changed.push(field);
  }
  if (changed.length) report.patched.push({ code: place.code, law: law.law_name, fields: changed });
}
