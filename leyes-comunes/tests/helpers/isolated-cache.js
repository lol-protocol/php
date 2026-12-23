// A temporary data folder for the cache-texts tests: it holds the index.json the test asks for and the texts the run
// downloads, and LAWS_DATA_DIR (`env`) points the PHP script at it, so a test never touches the real data.
import { createHash } from "node:crypto";
import { mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

/** The bundle of index.json for some invented entries: { xa: [[law name, reference URL], …] }. */
export const bundleOf = (P, laws) => ({
  [P.bundleKey]: Object.entries(laws).map(([tld, list]) => ({
    code: tld.toUpperCase(),
    tld,
    name: tld.toUpperCase(),
    region: "europe",
    lawCount: list.length,
    laws: list.map(([law_name, url]) => ({ law_name, [P.urlField]: url })),
  })),
});

const sourceId = (url) => createHash("sha1").update(url).digest("hex").slice(0, 10);
const csv = (rows) => rows.map((row) => row.map((v) => (/[",\n]/.test(v) ? `"${v.replace(/"/g, '""')}"` : v)).join(",") + "\n").join("");

/** @param {object} laws what bundleOf() takes */
export function isolatedCache(prefix, P, laws) {
  const dir = mkdtempSync(join(tmpdir(), prefix));
  const write = (name, text) => writeFileSync(join(dir, name), text);
  write("index.json", JSON.stringify(bundleOf(P, laws)));
  return {
    dir,
    env: { LAWS_DATA_DIR: dir },
    /** The path of a text of an entry. */
    textPath: (tld, file) => join(dir, tld, "texts", file),
    /** field_sources.csv from [code, law name, field, URL], and source_urls.csv with each URL once, under the id the first file points at. */
    writeSources(rows) {
      write("field_sources.csv", csv([["country_code", "law_name", "field", "source_id", "confidence", "checked"], ...rows.map(([code, law, field, url]) => [code, law, field, sourceId(url), "high", "2026-10-22"])]));
      write("source_urls.csv", csv([["source_id", "url"], ...[...new Set(rows.map((r) => r[3]))].map((url) => [sourceId(url), url])]));
    },
    remove: () => rmSync(dir, { recursive: true, force: true }),
  };
}
