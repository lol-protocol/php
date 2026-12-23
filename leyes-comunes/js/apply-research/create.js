// applyResearch() bound to one project's dataset.
import { addCountry } from "./add-country.js";
import { makeMain } from "./cli.js";
import { patchLaw } from "./patch-law.js";
import { groupFacts } from "./read.js";
import { makeUpsertSource } from "./upsert-source.js";

export function createApplyResearch({ dataset, parse }) {
  const { COLUMNS, META_FIELDS, MASTER_CSV, REQUIRED_FIELDS, TRANSLATED_FIELDS, loadMaster, loadSources, todayIso, validateRecords, writeCsv, writeSources } = dataset;

  // Only the descriptive values carry the mark in their text; names, dates, URLs and the enumerated columns stay plain
  // (a mark there would break their format), and the confidence of their source says the same.
  const mark = (field, value, confidence) => (confidence === "low" && TRANSLATED_FIELDS.includes(field) ? `${value} (unconfirmed)` : value);

  function applyResearch({ research, batch = {}, min = "low", today = todayIso(), write = true }) {
    const { records } = loadMaster(MASTER_CSV);
    const side = loadSources(MASTER_CSV);
    const report = { added: [], patched: [], skipped: [], nolaw: [], kept: [] };
    const ctx = { COLUMNS, REQUIRED_FIELDS, validateRecords, mark, upsertSource: makeUpsertSource({ records, side, today, COLUMNS, META_FIELDS }), records, side, batch, report, today };

    for (const place of groupFacts(research, { min }).values()) {
      const laws = records.filter((r) => r.country_code === place.code);
      if (place.nolaw !== null && !place.facts.size) report.nolaw.push({ code: place.code, reason: place.nolaw });
      else if (laws.length) patchLaw(place, laws, ctx);
      else addCountry(place, ctx);
    }

    const { errors } = validateRecords(records, COLUMNS, { today });
    if (errors.length) throw new Error(`the result would not validate, nothing was written:\n  ${errors.slice(0, 8).join("\n  ")}`);
    if (write && (report.added.length || report.patched.length)) {
      writeCsv(MASTER_CSV, COLUMNS, records);
      writeSources(MASTER_CSV, side.rows);
    }
    return report;
  }

  return { applyResearch, main: makeMain({ applyResearch, parse }) };
}
