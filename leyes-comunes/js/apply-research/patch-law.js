// A country that already has a law: patch its empty or different cells, and record the source of the ones a text confirms.
import { findLaw, isNotSpecified, isUnconfirmed, stripUnconfirmed } from "../dataset.js";

/** Whether a cell holds a value nobody doubts: not empty, not marked "(unconfirmed)" and not backed by a low-confidence source. */
function isFirm(law, field, { records, side }) {
  const value = law[field] ?? "";
  if (!value || isNotSpecified(value) || isUnconfirmed(value)) return false;
  const source = side.rows.find((s) => s.country_code === law.country_code && s.field === field && findLaw(records, s.country_code, s.law_name) === law);
  return source?.confidence !== "low";
}

export function patchLaw(place, laws, { COLUMNS, mark, upsertSource, records, side, report, today }) {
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
    // A weak fact never touches a firm value: when it says something else, it is only reported.
    if (!same && fact.conf === "low" && isFirm(law, field, { records, side })) {
      if (law[field] !== stripUnconfirmed(text)) report.kept.push({ code: place.code, law: law.law_name, field, current: law[field], proposed: fact.value });
      continue;
    }
    if (!upsertSource(law, field, fact, { keepStronger: same }) && same) continue;
    law[field] = text;
    law.last_checked = today;
    changed.push(field);
  }
  if (changed.length) report.patched.push({ code: place.code, law: law.law_name, fields: changed });
}
