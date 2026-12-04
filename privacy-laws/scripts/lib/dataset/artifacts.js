// The files built from the master CSV: one folder per country plus the bundle the web app loads.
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

  const countries = [...byCode.entries()]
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
  for (const c of countries) {
    files.set(
      `${c.tld}/info.json`,
      jsonFile({ code: c.code, name: c.name, tld: c.tld, region: c.region, lawCount: c.lawCount })
    );
    files.set(`${c.tld}/laws.json`, jsonFile(c.laws));
    files.set(`${c.tld}/laws.csv`, toCsv(COLUMNS, c.laws));
  }

  for (const [lang, dictionary] of Object.entries(translationDictionaries(translations, records))) {
    files.set(translationFile(lang), jsonFile(dictionary));
  }

  const strip = (law) => {
    const copy = { ...law };
    for (const field of COUNTRY_FIELDS) delete copy[field];
    return copy;
  };
  const bundleCountries = countries.map((c) => ({
    code: c.code,
    tld: c.tld,
    name: c.name,
    region: c.region,
    lawCount: c.lawCount,
    laws: c.laws.map(strip),
  }));
  const version = createHash("sha256")
    .update(JSON.stringify({ columns: COLUMNS, countries: bundleCountries }))
    .digest("hex")
    .slice(0, 12);

  return { countries, files, bundle: { version, countries: bundleCountries } };
}
