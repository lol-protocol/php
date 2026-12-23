import { test } from "node:test";
import assert from "node:assert/strict";
import { existsSync, readFileSync, writeFileSync, mkdirSync } from "node:fs";
import { join } from "node:path";
import { isolatedCache } from "./helpers/isolated-cache.js";

/** ctx: what is each module's own (index, readIndex, php, run, skip, live, P). */
export function defineCacheTextsRegressions({ index, readIndex, php, run, skip, live, P }) {
  // Regressions found in review.
  test("switching the format without --force rewrites the file instead of keeping a stale 304", { skip }, () => {
    assert.equal(run(["--only=xa", "--format=txt", "--force"]).status, 0); // start from plain-text copies
    const md = run(["--only=xa"]);
    assert.match(md.stdout, /Done: 0 new, 5 updated/);
    assert.ok(existsSync(join(live.dataDir, "xa", "texts", "ley-organica-uno.md")));
    assert.ok(!existsSync(join(live.dataDir, "xa", "texts", "ley-organica-uno.txt")));
    assert.deepEqual(index("xa").map((e) => e.file).filter((f) => !f.endsWith(".md")), []);
  });

  test("a changed reference URL is refetched, not answered from the old validators", { skip }, () => {
    const file = join(live.dataDir, "xa", "texts", "index.json");
    const entries = JSON.parse(readFileSync(file, "utf-8"));
    const plain = entries.find((e) => e.slug === "law-plain");
    const current = plain.source;
    plain.source = `${current}?old=1`;
    writeFileSync(file, JSON.stringify(entries));
    const { stdout } = run(["--only=xa"]);
    assert.doesNotMatch(stdout, /law-plain {2}\(304/);
    assert.equal(index("xa").find((e) => e.slug === "law-plain").source, current);
  });

  test("a path in index.json is never trusted for deleting files", { skip }, () => {
    const victim = join(live.workDir, "victim.txt");
    writeFileSync(victim, "keep me");
    const file = join(live.dataDir, "xa", "texts", "index.json");
    const entries = JSON.parse(readFileSync(file, "utf-8"));
    entries.find((e) => e.slug === "law-plain").file = "../../victim.txt";
    writeFileSync(file, JSON.stringify(entries));
    run(["--only=xa", "--format=txt", "--force"]);
    assert.equal(readFileSync(victim, "utf-8"), "keep me");
  });

  test("cached text of a law that left the dataset is removed, other files are left alone", { skip }, () => {
    const dir = join(live.dataDir, "xa", "texts");
    writeFileSync(join(dir, "retired-law.md"), "old text");
    writeFileSync(join(dir, "README-by-hand.docx"), "not ours");
    const { stdout } = run(["--only=xa"]);
    assert.match(stdout, /\[gone\] xa\/retired-law\.md/);
    assert.ok(!existsSync(join(dir, "retired-law.md")));
    assert.ok(existsSync(join(dir, "README-by-hand.docx")));
  });

  test("a country left with nothing to fetch loses its old texts too", { skip }, () => {
    const iso = isolatedCache("laws-empty-");
    try {
      iso.writeIndex({ [P.bundleKey]: [{ code: "XD", tld: "xd", name: "D", region: "europe", lawCount: 1, laws: [{ law_name: "No link", [P.urlField]: "" }] }] });
      const dir = join(iso.dir, "xd", "texts");
      mkdirSync(dir, { recursive: true });
      writeFileSync(join(dir, "old.md"), "old text");
      writeFileSync(join(dir, "index.json"), JSON.stringify([{ slug: "old", file: "old.md", status: "ok" }]));
      assert.equal(php(["--delay=0"], { env: iso.env }).status, 0);
      assert.ok(!existsSync(join(dir, "old.md")));
      assert.deepEqual(readIndex(iso.dir, "xd"), []);
    } finally {
      iso.remove();
    }
  });

  test("private and loopback addresses are refused unless explicitly allowed", { skip }, () => {
    const iso = isolatedCache("laws-ssrf-");
    const isolated = iso.dir;
    try {
      const bundle = { [P.bundleKey]: [{ code: "XC", tld: "xc", name: "C", region: "europe", lawCount: 3, laws: [
        { law_name: "Internal", [P.urlField]: `${live.server.url}/law.html` },
        { law_name: "Metadata", [P.urlField]: "http://169.254.169.254/latest/meta-data/" },
        { law_name: "Other scheme", [P.urlField]: "file:///etc/passwd" },
      ] }] };
      iso.writeIndex(bundle);
      const result = php(["--delay=0", "--timeout=5"], { env: iso.env });
      assert.equal(result.status, 0, result.stderr);
      assert.match(result.stdout, /\[fail\] xc\/internal {2}refusing to fetch a private address \(127\.0\.0\.1\)/);
      assert.match(result.stdout, /\[fail\] xc\/metadata {2}refusing to fetch a private address \(169\.254\.169\.254\)/);
      assert.doesNotMatch(result.stdout, /xc\/other-scheme/); // not http(s): never even attempted
      assert.deepEqual(readIndex(isolated, "xc").map((e) => e.status), ["error", "error"]);
      assert.ok(!existsSync(join(isolated, "xc", "texts", "internal.md")));
    } finally {
      iso.remove();
    }
  });
}
