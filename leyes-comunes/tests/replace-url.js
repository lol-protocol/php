// replace-url: one dead link is swapped in the master CSV and in the field sources in a single command.
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { makeSandbox } from "./helpers/sandbox.js";
import { createReplaceUrl } from "../js/replace-url.js";

/** ctx: what is each module's own (real, P). */
export function defineReplaceUrl({ real, P }) {
  function sandbox() {
    const { dir, master, dataset } = makeSandbox(real, "replace-url");
    return { dir, master, dataset, run: createReplaceUrl({ dataset, urlField: P.urlField }) };
  }

  test("a URL is replaced in the master CSV and in every field source that uses it", () => {
    const { master, dataset, run, dir } = sandbox();
    const { records } = real.loadMaster(master);
    const from = records.find((r) => r[P.urlField].startsWith("https://"))?.[P.urlField];
    assert.ok(from, "the data has a reference URL");
    const to = "https://example.org/replacement";

    const counted = run.replaceUrl({ from, to, write: false });
    assert.ok(counted.master >= 1);
    assert.equal(real.loadMaster(master).records.filter((r) => r[P.urlField] === from).length, counted.master, "dry run writes nothing");

    const done = run.replaceUrl({ from, to });
    assert.deepEqual(done, counted);
    assert.equal(real.loadMaster(master).records.filter((r) => r[P.urlField] === from).length, 0);
    assert.equal(real.loadMaster(master).records.filter((r) => r[P.urlField] === to).length, done.master);
    const sources = real.loadSources(master).rows;
    assert.equal(sources.filter((s) => s.url === from).length, 0);
    assert.equal(sources.filter((s) => s.url === to).length, done.sources);
    assert.match(readFileSync(master, "utf-8"), /example\.org\/replacement/);
    void dir;
  });

  test("a URL that is the start of a longer one leaves the longer one alone", () => {
    const { master, run } = sandbox();
    const { records } = real.loadMaster(master);
    const longer = records.find((r) => r[P.urlField].startsWith("https://"))[P.urlField];
    assert.deepEqual(run.replaceUrl({ from: longer.slice(0, -1), to: "https://example.org/x" }), { master: 0, sources: 0 });
    assert.ok(real.loadMaster(master).records.some((r) => r[P.urlField] === longer));
  });

  test("replace-url refuses a missing, identical or private target", () => {
    const { run } = sandbox();
    assert.throws(() => run.replaceUrl({ from: "https://a.example/x", to: "" }), /both the old and the new URL/);
    assert.throws(() => run.replaceUrl({ from: "https://a.example/x", to: "https://a.example/x" }), /the same/);
    assert.throws(() => run.replaceUrl({ from: "https://a.example/x", to: "http://127.0.0.1/x" }), /public http/);
    assert.deepEqual(run.replaceUrl({ from: "https://never.example/there", to: "https://b.example/y" }), { master: 0, sources: 0 });
  });
}
