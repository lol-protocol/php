// The source files: each URL once in source_urls.csv (id = hash of the URL), field_sources.csv pointing at it.
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";

/** ctx: what is each module's own (real, sandbox). */
export function defineSources({ real, sandbox }) {
  test("the real source files are consistent: ids are the hash of their URL, each URL once, none unused", () => {
    const { problems, rows } = real.loadSources(real.MASTER_CSV);
    assert.deepEqual(problems, []);
    assert.ok(rows.length > 100 && rows.every((r) => /^https?:\/\//.test(r.url)));
    // Read the file with the CSV parser: a URL with a comma is quoted.
    const stored = real.loadSide(real.MASTER_CSV, real.SOURCE_URLS_FILE, real.SOURCE_URL_COLUMNS).rows.map((r) => r.url);
    assert.equal(stored.length, new Set(rows.map((r) => r.url)).size, "one row per distinct URL");
    assert.deepEqual(stored, [...stored].sort(), "URLs sorted");
  });

  test("the id depends only on the URL, so two people adding the same URL agree", () => {
    assert.equal(real.sourceId("https://example.org/a"), real.sourceId("https://example.org/a"));
    assert.notEqual(real.sourceId("https://example.org/a"), real.sourceId("https://example.org/b"));
    assert.match(real.sourceId("https://example.org/a"), /^[0-9a-f]{10}$/);
  });

  test("loadSources reports a forged id, a missing id, a URL stored twice and an unused URL", () => {
    const { dir, master } = sandbox();
    const urls = join(dir, real.SOURCE_URLS_FILE);
    const text = readFileSync(urls, "utf-8");
    const [header, first, second, ...rest] = text.trim().split("\n");
    const [id1, url1] = first.split(",");
    // forged id, the same URL twice under its right id, and an unused URL
    writeFileSync(urls, [header, `0000000000,${url1}`, first, first, `${real.sourceId("https://unused.example/x")},https://unused.example/x`, second, ...rest].join("\n") + "\n");
    const { problems } = real.loadSources(master);
    assert.ok(problems.some((p) => /is not the id of its URL/.test(p)), problems.join("\n"));
    assert.ok(problems.some((p) => /appears twice/.test(p)));
    assert.ok(problems.some((p) => /stored twice/.test(p)));
    assert.ok(problems.some((p) => /used by no source/.test(p)));
    assert.ok(id1.length === 10);
    // and a source pointing at an id the file does not have
    writeFileSync(urls, [header, ...rest].join("\n") + "\n");
    assert.ok(real.loadSources(master).problems.some((p) => /is not in source_urls\.csv/.test(p)));
  });
}
