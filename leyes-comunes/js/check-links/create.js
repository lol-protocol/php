// createCheckLinks: builds a project's checkUrl, collectUrls and main, bound to what it alone knows.
import { writeFileSync } from "node:fs";
import { parseArgs } from "./args.js";
import { makeCollector } from "./collect.js";
import { makeChecker } from "./http.js";
import { mapLimit } from "./pool.js";
import { writeStepSummary } from "./summary.js";

/**
 * @param {object} config
 * @param {string} config.urlField column of the master CSV that holds each law's reference URL
 * @param {string} config.unit what a row is, for the summary heading ("country", "jurisdiction")
 * @param {string} config.userAgent sent with every request, so a server's logs point back to this project
 * @param {{MASTER_CSV: string, loadMaster: Function, loadSources: Function, findLaw: Function}} config.dataset
 *        the project's own ./lib/dataset.js, imported with `import * as dataset`
 */
export function createCheckLinks({ urlField, unit, userAgent, dataset }) {
  const { checkUrl } = makeChecker({ userAgent });
  const collectUrls = makeCollector({ urlField, dataset });

  async function main(argv = process.argv.slice(2)) {
    const options = parseArgs(argv);
    const { records } = dataset.loadMaster(options.csv);
    const sources = options.sources ? dataset.loadSources(options.csv ?? dataset.MASTER_CSV).rows : [];
    const byUrl = collectUrls(records, sources, options.only);

    const urls = [...byUrl.keys()];
    const results = await mapLimit(urls, options.concurrency, async (url) => {
      const result = { url, laws: byUrl.get(url), ...(await checkUrl(url, options)) };
      const mark = { ok: "ok  ", warning: "warn", broken: "FAIL" }[result.status];
      console.log(`[${mark}] ${result.code ?? "---"}  ${url}${result.detail ? `  ${result.detail}` : ""}`);
      return result;
    });

    const broken = results.filter((r) => r.status === "broken");
    const warnings = results.filter((r) => r.status === "warning");
    console.log(`\n${urls.length} URLs: ${urls.length - broken.length - warnings.length} ok, ${warnings.length} warnings, ${broken.length} broken`);

    if (options.json) writeFileSync(options.json, `${JSON.stringify({ checkedAt: new Date().toISOString(), results }, null, 2)}\n`);
    writeStepSummary({ unit, urls, broken, warnings });
    return broken.length ? 1 : 0;
  }

  return { checkUrl, collectUrls, main };
}
