// The files built from the master CSV: one folder per jurisdiction plus the bundle the web app loads.
import { createHash } from "node:crypto";
import { COUNTRY_FIELDS, jsonFile, tldOf, toCsv, translationFile, withSideData } from "../../../../leyes-comunes/dataset-core.js";
import { COLUMNS } from "./constants.js";
import { translationDictionaries } from "./core.js";

/**
 * Each law as published: its columns plus `sources` ({field: {url, confidence, checked}})
 * and `changes` (newest first: {date, field, from, to}).
 */
export function buildArtifacts(records, { sources = [], changes = [], translations = [] } = {}) {
  const byCode = new Map();
  for (const record of withSideData(records, sources, changes)) {
    if (!byCode.has(record.country_code)) byCode.set(record.country_code, []);
    byCode.get(record.country_code).push(record);
  }

  const jurisdictions = [...byCode.entries()]
    .map(([code, laws]) => ({
      code,
      tld: tldOf(code),
      name: laws[0].country_name,
      region: laws[0].region,
      lawCount: laws.length,
      laws,
    }))
    .sort((a, b) => (a.name < b.name ? -1 : a.name > b.name ? 1 : 0));

  const files = new Map();
  for (const j of jurisdictions) {
    files.set(
      `${j.tld}/info.json`,
      jsonFile({ code: j.code, name: j.name, tld: j.tld, region: j.region, lawCount: j.lawCount })
    );
    files.set(`${j.tld}/laws.json`, jsonFile(j.laws));
    files.set(`${j.tld}/laws.csv`, toCsv(COLUMNS, j.laws));
  }

  for (const [lang, dictionary] of Object.entries(translationDictionaries(translations, records))) {
    files.set(translationFile(lang), jsonFile(dictionary));
  }

  const strip = (law) => {
    const copy = { ...law };
    for (const field of COUNTRY_FIELDS) delete copy[field];
    return copy;
  };
  const bundleJurisdictions = jurisdictions.map((j) => ({
    code: j.code,
    tld: j.tld,
    name: j.name,
    region: j.region,
    lawCount: j.lawCount,
    laws: j.laws.map(strip),
  }));
  const version = createHash("sha256")
    .update(JSON.stringify({ columns: COLUMNS, jurisdictions: bundleJurisdictions }))
    .digest("hex")
    .slice(0, 12);

  return { jurisdictions, files, bundle: { version, jurisdictions: bundleJurisdictions } };
}
