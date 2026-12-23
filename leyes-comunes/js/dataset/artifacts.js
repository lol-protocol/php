// The files built from the master CSV: one folder per unit (country or jurisdiction) plus the bundle the web app loads.
// `bundleKey` is the name of the list in the bundle and in the result ("countries" or "jurisdictions").
import { createHash } from "node:crypto";
import { byText } from "./checks.js";
import { jsonFile, toCsv } from "./csv.js";
import { COUNTRY_FIELDS, tldOf, translationFile } from "./names.js";
import { withSideData } from "./side-data.js";

export function createArtifacts({ bundleKey, COLUMNS, translationDictionaries }) {
  /**
   * Each law as published: its columns plus `sources` ({field: {url, confidence, checked}})
   * and `changes` (newest first: {date, field, from, to}).
   */
  function buildArtifacts(records, { sources = [], changes = [], translations = [] } = {}) {
    const byCode = new Map();
    for (const record of withSideData(records, sources, changes)) {
      if (!byCode.has(record.country_code)) byCode.set(record.country_code, []);
      byCode.get(record.country_code).push(record);
    }

    const units = [...byCode.entries()]
      .map(([code, laws]) => ({ code, tld: tldOf(code), name: laws[0].country_name, region: laws[0].region, lawCount: laws.length, laws }))
      .sort((a, b) => byText(a.name, b.name));

    const files = new Map();
    for (const u of units) {
      files.set(`${u.tld}/info.json`, jsonFile({ code: u.code, name: u.name, tld: u.tld, region: u.region, lawCount: u.lawCount }));
      files.set(`${u.tld}/laws.json`, jsonFile(u.laws));
      files.set(`${u.tld}/laws.csv`, toCsv(COLUMNS, u.laws));
    }
    for (const [lang, dictionary] of Object.entries(translationDictionaries(translations, records))) {
      files.set(translationFile(lang), jsonFile(dictionary));
    }

    const strip = (law) => {
      const copy = { ...law };
      for (const field of COUNTRY_FIELDS) delete copy[field];
      return copy;
    };
    const inBundle = units.map(({ code, tld, name, region, lawCount, laws }) => ({ code, tld, name, region, lawCount, laws: laws.map(strip) }));
    const version = createHash("sha256")
      .update(JSON.stringify({ columns: COLUMNS, [bundleKey]: inBundle }))
      .digest("hex")
      .slice(0, 12);

    return { [bundleKey]: units, files, bundle: { version, [bundleKey]: inBundle } };
  }

  return { buildArtifacts };
}
