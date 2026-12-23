// The check-links CLI against a local PHP server, and how the per-value sources are collected. Shared by privacy-laws/ and
// copyright-laws/ (their tests/check-links-cli.test.js are shims).
import { after, before, test } from "node:test";
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { hasPhp, startPhpServer } from "./helpers/php-server.js";
import { fileURLToPath } from "node:url";

const fixtures = fileURLToPath(new URL("./fixtures", import.meta.url));

/** ctx: the module's own root and dataset, its check-links functions, and its profile (urlField, unit). */
export function defineCheckLinksCli({ root, skip, urlField, unit, checkUrl, collectUrls, dataset: { COLUMNS, SOURCE_COLUMNS, loadMaster, toCsv } }) {
  let server;
  let work;
  before(async () => {
    if (!hasPhp) return;
    server = await startPhpServer(fixtures, { router: join(fixtures, "links-router.php") });
    work = mkdtempSync(join(tmpdir(), "laws-links-"));
  });
  after(async () => {
    await server?.stop();
    if (work) rmSync(work, { recursive: true, force: true });
  });

  test("the CLI checks every URL of the CSV, reports and fails only on broken links", { skip }, () => {
    const template = loadMaster().records[0];
    const row = (code, path) => ({ ...template, country_code: code, law_name: `Law ${code}`, [urlField]: path.startsWith("http") ? path : `${server.url}${path}` });
    const rows = [row("AA", "/ok"), row("AB", "/head-refused"), row("AC", "/moved"), row("AD", "/blocked"), row("AE", "/gone"), row("AF", "/error"), row("AG", "http://127.0.0.1:9/closed"), row("AH", "/ok")];
    const csv = join(work, "master.csv");
    writeFileSync(csv, toCsv(COLUMNS, rows));
    const summaryFile = join(work, "summary.md");
    writeFileSync(summaryFile, "");

    const run = spawnSync(process.execPath, [join(root, "scripts", "check-links.js"), `--csv=${csv}`, `--json=${join(work, "report.json")}`, "--timeout=5"], {
      encoding: "utf-8",
      env: { ...process.env, GITHUB_STEP_SUMMARY: summaryFile },
    });
    assert.equal(run.status, 1, run.stdout + run.stderr);
    assert.match(run.stdout, /7 URLs: 3 ok, 2 warnings, 2 broken/); // a refused connection (port 9) is broken, not a timeout // the two /ok rows share one URL

    const { results } = JSON.parse(readFileSync(join(work, "report.json"), "utf-8"));
    const by = (path) => results.find((r) => r.url.endsWith(path));
    assert.equal(by("/head-refused").status, "ok"); // HEAD refused, GET works
    assert.equal(by("/moved").finalUrl.endsWith("/ok"), true);
    assert.equal(by("/blocked").status, "warning");
    assert.equal(by("/gone").code, 404);
    assert.equal(by("/error").code, 500);
    assert.equal(by("/error").status, "warning"); // a server error, also on retry, is not a dead page
    assert.equal(by("/closed").status, "broken");
    assert.deepEqual(by("/ok").laws, ["AA Law AA", "AH Law AH"]);

    const summary = readFileSync(summaryFile, "utf-8");
    assert.match(summary, new RegExp(`### Reference links \\(${unit} data\\)`));
    assert.match(summary, /\| AE Law AE \| .*\/gone \| HTTP 404 \|/);

    const only = spawnSync(process.execPath, [join(root, "scripts", "check-links.js"), `--csv=${csv}`, "--only=aa,ab", "--timeout=5"], { encoding: "utf-8" });
    assert.equal(only.status, 0, only.stdout);
    assert.match(only.stdout, /2 URLs: 2 ok/);
    assert.equal(spawnSync(process.execPath, [join(root, "scripts", "check-links.js"), "--nope"], { encoding: "utf-8" }).status, 2);
  });

  test("a page that redirects forever (a cookie wall) only warns, with the wording Node really produces", { skip }, async () => {
    const result = await checkUrl(`${server.url}/loop`, { timeoutMs: 5000 });
    assert.match(result.detail, /redirect count exceeded/);
    assert.equal(result.status, "warning");
  });

  test("per-value sources are checked too, labelled with the value they back", () => {
    const template = loadMaster().records[0];
    const records = [
      { ...template, country_code: "AA", law_name: "Law A", [urlField]: "https://example.org/a" },
      { ...template, country_code: "BB", law_name: "Law B1", [urlField]: "https://example.org/b" },
      { ...template, country_code: "BB", law_name: "Law B2", [urlField]: "https://example.org/b" },
    ];
    const sources = [
      { country_code: "AA", law_name: "", field: "penalties_range", url: "https://example.org/a", confidence: "high", checked: "2026-10-15" },
      { country_code: "AA", law_name: "", field: "exemptions", url: "https://example.org/s", confidence: "low", checked: "2026-10-15" },
      { country_code: "BB", law_name: "Law B2", field: "notes", url: "https://example.org/s", confidence: "low", checked: "2026-10-15" },
      { country_code: "ZZ", law_name: "", field: "notes", url: "https://example.org/orphan", confidence: "low", checked: "2026-10-15" },
    ];
    const byUrl = collectUrls(records, sources);
    assert.deepEqual([...byUrl.keys()].sort(), ["https://example.org/a", "https://example.org/b", "https://example.org/s"]);
    assert.deepEqual(byUrl.get("https://example.org/a"), ["AA Law A", "AA Law A (source of penalties_range)"]);
    assert.deepEqual(byUrl.get("https://example.org/s"), ["AA Law A (source of exemptions)", "BB Law B2 (source of notes)"]);
    assert.deepEqual([...collectUrls(records, sources, ["bb"]).keys()].sort(), ["https://example.org/b", "https://example.org/s"]);
    assert.equal(SOURCE_COLUMNS.length, 6);
  });
}
