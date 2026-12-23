// Reading a research file (code,field,value,conf,source) and grouping its facts by country.
import { readFileSync } from "node:fs";
import { stripUnconfirmed } from "../dataset.js";

export const RANK = { high: 3, medium: 2, low: 1 };
const clean = (value) => String(value ?? "").replace(/\s+/g, " ").trim();
const isUnknown = (value) => !value || /^unknown\b/i.test(value);

/** Report lines for the weak facts that were left out because the law already has a firm value there. */
export const keptLines = (kept) => kept.map((k) => `  = ${k.code} ${k.law}: ${k.field} kept "${k.current}"; a low-confidence source says "${k.proposed}"`);
/** Parses `code,field,value,conf,source` (quoted values allowed) with `parse`, the csv-parse of the calling project. */
export function readResearch(path, parse) {
  return parse(readFileSync(path, "utf-8"), { columns: true, relax_column_count: true, skip_empty_lines: true, trim: true });
}

/** `CODE | name | region` lines, as an object keyed by code. */
export function readBatch(path) {
  const out = {};
  for (const line of readFileSync(path, "utf-8").split("\n")) {
    const [code, name, region] = line.split("|").map((x) => x.trim());
    if (code && name) out[code] = { name, region };
  }
  return out;
}

/** Groups the facts of a research file by country: { facts: Map(field -> {value, conf, source}), nolaw }. */
export function groupFacts(rows, { min = "low" } = {}) {
  if (!(min in RANK)) throw new Error(`min must be one of ${Object.keys(RANK).join("|")}, got ${JSON.stringify(min)}`);
  const places = new Map();
  for (const r of rows) {
    const place = places.get(r.code) ?? { code: r.code, facts: new Map(), nolaw: null };
    places.set(r.code, place);
    const conf = clean(r.conf).toLowerCase();
    const value = clean(r.value);
    if (r.field === "status") {
      if (/^NOLAW/i.test(value)) place.nolaw = clean(value.replace(/^NOLAW:?\s*/i, ""));
      continue;
    }
    if (isUnknown(value) || (RANK[conf] ?? 0) < RANK[min]) continue;
    const before = place.facts.get(r.field);
    if (!before || RANK[conf] > RANK[before.conf]) place.facts.set(r.field, { value: stripUnconfirmed(value), conf, source: clean(r.source) });
  }
  return places;
}
