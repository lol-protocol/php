// The source files: each URL once in source_urls.csv (id = hash of the URL), field_sources.csv pointing at it. (part 2)
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { isUnconfirmed } from "../js/dataset.js";

/** ctx: what is each module's own (real, sandbox, P). */
export function defineSources2({ real, sandbox, P }) {
  test("sources add stores a new URL once, replaces the source of a value, and reuses a URL that is already there", () => {
    const { master, dataset, run } = sandbox();
    const { records } = real.loadMaster(master);
    const single = records.find((r) => records.filter((x) => x.country_code === r.country_code).length === 1);
    const url = "https://example.org/new-source";
    const before = real.loadSources(master).rows.length;

    const added = run.addSource({ code: single.country_code.toLowerCase(), field: "notes", url, confidence: "low", checked: "2026-11-01" });
    assert.equal(added.replaced, real.loadSources(master).rows.filter((s) => s.country_code === single.country_code && s.field === "notes").length > 1);
    const after = real.loadSources(master);
    assert.deepEqual(after.problems, []);
    assert.equal(after.rows.filter((s) => s.url === url).length, 1);
    assert.ok(after.rows.length >= before);

    // the same value again with another URL: replaced, not duplicated; the first URL is unused now and disappears
    run.addSource({ code: single.country_code, field: "notes", url: "https://example.org/other", confidence: "high" });
    const again = real.loadSources(master);
    assert.equal(again.rows.filter((s) => s.country_code === single.country_code && s.field === "notes").length, 1);
    assert.equal(again.rows.some((s) => s.url === url), false);
    assert.deepEqual(again.problems, []);
    assert.deepEqual(real.validateSources(again.rows, records), []);
    void dataset;
  });

  test("sources add refuses what the validation would reject", () => {
    const { run } = sandbox();
    assert.throws(() => run.addSource({ code: "ZZ", field: "notes", url: "https://example.org/x" }), /no law for ZZ/);
    assert.throws(() => run.addSource({ code: P.sample, field: "data_status", url: "https://example.org/x" }), /content column/);
    assert.throws(() => run.addSource({ code: P.sample, field: "notes", url: "http://127.0.0.1/x" }), /public http/);
    assert.throws(() => run.addSource({ code: P.sample, field: "notes", url: "https://example.org/x", confidence: "sure" }), /confidence must be/);
    for (const checked of ["yesterday", "2999-01-01"]) {
      assert.throws(() => run.addSource({ code: P.sample, field: "notes", url: "https://example.org/x", checked }), /checked must be a real/);
    }
  });

  test("sources add refuses a firm source for a value still marked (unconfirmed)", () => {
    const { master, run } = sandbox();
    const { records } = real.loadMaster(master);
    const law = records.find((r) => records.filter((x) => x.country_code === r.country_code).length === 1 && real.TRANSLATED_FIELDS.some((f) => isUnconfirmed(r[f])));
    const field = real.TRANSLATED_FIELDS.find((f) => isUnconfirmed(law[f]));
    const source = { code: law.country_code, field, url: "https://example.org/x" };
    assert.throws(() => run.addSource(source), /unconfirmed/);
    run.addSource({ ...source, confidence: "low" });
    assert.deepEqual(real.validateSources(real.loadSources(master).rows, records), []);
  });

  test("sources fix recomputes the id of a URL edited by hand and keeps its sources", () => {
    const { dir, master, run } = sandbox();
    const urls = join(dir, real.SOURCE_URLS_FILE);
    const lines = readFileSync(urls, "utf-8").trim().split("\n");
    const [id, url] = lines[1].split(",");
    const before = real.loadSources(master).rows.filter((s) => s.url === url).length;
    assert.ok(before >= 1);
    lines[1] = `${id},${url}-fixed`; // somebody edited the URL but not its id
    writeFileSync(urls, lines.join("\n") + "\n");
    assert.ok(real.loadSources(master).problems.length > 0);
    const done = run.fixSources({});
    assert.ok(done.sources > 100);
    const after = real.loadSources(master);
    assert.deepEqual(after.problems, []);
    assert.equal(after.rows.filter((s) => s.url === `${url}-fixed`).length, before);
  });
}
