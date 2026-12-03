// A country with no law in the master yet: a new row, if it passes the project's own validation.
import { RANK } from "./read.js";

export function addCountry(place, { COLUMNS, REQUIRED_FIELDS, validateRecords, mark, upsertSource, records, batch, report, today }) {
  // Every required column must come from the research or the batch file.
  const row = Object.fromEntries(COLUMNS.map((c) => [c, ""]));
  const named = batch[place.code];
  row.country_code = place.code;
  row.country_name = named?.name ?? "";
  row.region = named?.region ?? "";
  for (const [field, fact] of place.facts) if (COLUMNS.includes(field) && !["country_code", "country_name", "region"].includes(field)) row[field] = mark(field, fact.value, fact.conf);
  const confs = [...place.facts.values()].map((f) => f.conf);
  row.data_status = "researched";
  row.confidence = confs.sort((a, b) => RANK[a] - RANK[b])[0] ?? "low";
  row.last_checked = today;
  // The project's own validation says what a row still lacks (required columns, formats): a row that
  // would not pass is left out and reported, the others go ahead.
  const line = `line ${records.length + 2}: `;
  const problems = validateRecords([...records, row], COLUMNS, { today }).errors.filter((e) => e.startsWith(line)).map((e) => e.slice(line.length));
  const missing = REQUIRED_FIELDS.filter((f) => !row[f]);
  if (missing.length || problems.length) {
    report.skipped.push({ code: place.code, why: missing.length ? `missing ${missing.join(", ")}` : problems.join("; ") });
    return;
  }
  records.push(row);
  for (const [field, fact] of place.facts) if (COLUMNS.includes(field) && field !== "country_name") upsertSource(row, field, fact);
  report.added.push({ code: place.code, law: row.law_name, confidence: row.confidence });
}
