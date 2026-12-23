// field_sources.csv and source_urls.csv: reading them as one table, writing them back.
import { existsSync, readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { SOURCES_FILE, SOURCE_COLUMNS, SOURCE_FILE_COLUMNS, SOURCE_URLS_FILE, SOURCE_URL_COLUMNS, sourceId } from "./names.js";
import { headerProblem } from "./checks.js";
import { writeCsv } from "./csv.js";

export function makeSources({ masterCsv, parseMaster }) {
  /**
   * field_sources.csv with its URLs resolved: rows `{country_code, law_name, field, url, confidence, checked}` (the form
   * everything else uses), plus `problems`, what is wrong in the two files (header, unknown or forged ids, a URL stored
   * twice, a URL nobody uses). A missing file is an empty table.
   */
  function loadSources(masterPath = masterCsv) {
    const path = join(dirname(masterPath), SOURCES_FILE);
    const urlsPath = join(dirname(masterPath), SOURCE_URLS_FILE);
    const problems = [];
    const checkHeader = (records, header, columns, file) => {
      const problem = records.length ? headerProblem(header, columns, file) : null;
      if (problem) problems.push(problem);
    };
    const urls = new Map(); // id -> url
    if (existsSync(urlsPath)) {
      const { records, header } = parseMaster(readFileSync(urlsPath, "utf-8"));
      checkHeader(records, header, SOURCE_URL_COLUMNS, SOURCE_URLS_FILE);
      const seenUrls = new Set();
      records.forEach((r, i) => {
        const where = `${SOURCE_URLS_FILE} line ${i + 2}`;
        if (urls.has(r.source_id)) problems.push(`${where}: source_id ${r.source_id} appears twice`);
        if (seenUrls.has(r.url)) problems.push(`${where}: the URL is stored twice (${r.url})`);
        if (r.source_id !== sourceId(r.url)) problems.push(`${where}: source_id ${r.source_id} is not the id of its URL (expected ${sourceId(r.url)})`);
        urls.set(r.source_id, r.url);
        seenUrls.add(r.url);
      });
    }
    if (!existsSync(path)) return { rows: [], header: SOURCE_COLUMNS, path, urlsPath, problems };
    const { records, header } = parseMaster(readFileSync(path, "utf-8"));
    checkHeader(records, header, SOURCE_FILE_COLUMNS, SOURCES_FILE);
    const used = new Set();
    const rows = records.map(({ source_id: id, ...rest }, i) => {
      used.add(id);
      if (!urls.has(id)) problems.push(`${SOURCES_FILE} line ${i + 2}: source_id ${JSON.stringify(id)} is not in ${SOURCE_URLS_FILE}`);
      return { country_code: rest.country_code, law_name: rest.law_name, field: rest.field, url: urls.get(id) ?? "", confidence: rest.confidence, checked: rest.checked };
    });
    for (const [id, url] of urls) if (!used.has(id)) problems.push(`${SOURCE_URLS_FILE}: ${id} (${url}) is used by no source`);
    return { rows, header: SOURCE_COLUMNS, path, urlsPath, problems };
  }

  /** Writes the sources back as the two files: the URLs sorted (one row each) and the sources pointing at them. */
  function writeSources(masterPath, rows) {
    const unique = [...new Set(rows.map((r) => r.url))].sort();
    writeCsv(join(dirname(masterPath), SOURCE_URLS_FILE), SOURCE_URL_COLUMNS, unique.map((url) => ({ source_id: sourceId(url), url })));
    writeCsv(join(dirname(masterPath), SOURCES_FILE), SOURCE_FILE_COLUMNS, rows.map((r) => ({ ...r, source_id: sourceId(r.url) })));
  }

  return { loadSources, writeSources };
}
