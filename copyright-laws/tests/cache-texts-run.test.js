import { before, test } from "node:test";
import assert from "node:assert/strict";
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { dataDir, index, index_of, pageDir, php, run, server, skip, workDir } from "./helpers/cache-texts-env.js";

test("--dry-run lists the plan without touching the network or disk", { skip }, () => {
  const { stdout, status } = run(["--dry-run"]);
  assert.equal(status, 0);
  assert.match(stdout, /\[plan\] xa\/ley-organica-uno\.md/);
  assert.match(stdout, /\[plan\] xa\/ley-organica-uno-2\.md/); // duplicate names get a numeric suffix
  assert.match(stdout, /\[plan\] xa\/law-latin1-nandu\.md/); // accents are transliterated
  assert.ok(!existsSync(join(dataDir, "xa", "texts")));
});

test("first run stores text only; skipped and failed pages are reported", { skip }, () => {
  const { stdout, status } = run();
  assert.equal(status, 0, stdout);
  assert.match(stdout, /Done: 5 new, 0 updated, 0 unchanged, 2 skipped, 2 failed/);
  assert.match(stdout, /\[skip\] xb\/law-pdf {2}PDF documents are not converted/);
  assert.match(stdout, /\[skip\] xb\/law-empty {2}no readable text/);
  assert.match(stdout, /\[fail\] xb\/law-forbidden {2}HTTP 403/);
  assert.match(stdout, /\[fail\] xb\/law-down/);

  const md = readFileSync(join(dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8");
  assert.match(md, /^---\nsource: "http:\/\/127\.0\.0\.1:\d+\/law\.html"\nlaw: "Ley Orgánica Uno"\ntitle: "Ley Orgánica 3\/2018 – AEPD"\nfetched: "\d{4}-\d\d-\d\dT[\d:]+Z"\n---\n\n# Ley Orgánica/);
  assert.ok(!/<[a-z!/]/i.test(md), "no HTML tags may be stored");

  const latin1 = readFileSync(join(dataDir, "xa", "texts", "law-latin1-nandu.md"), "utf-8");
  assert.match(latin1, /Información personal niño año/); // iso-8859-1 page converted to UTF-8
  assert.ok(existsSync(join(dataDir, "xa", "texts", "law-redirect.md"))); // 302 followed

  const entries = index("xa");
  assert.equal(entries.length, 5);
  assert.deepEqual(entries.map((e) => e.status), ["ok", "ok", "ok", "ok", "ok"]);
  assert.match(entries.find((e) => e.slug === "ley-organica-uno").etag, /^"[0-9a-f]{32}"$/);
  assert.deepEqual(index("xb").map((e) => `${e.slug}:${e.status}`), ["law-down:error", "law-empty:skipped", "law-forbidden:error", "law-pdf:skipped"]);
  assert.ok(!existsSync(join(dataDir, "xb", "texts", "law-pdf.md")));
});

test("second run revalidates: 304 or identical text, nothing rewritten", { skip }, () => {
  const before = readFileSync(join(dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8");
  const { stdout } = run();
  assert.match(stdout, /\[same\] xa\/ley-organica-uno {2}\(304 not modified\)/);
  assert.match(stdout, /\[same\] xa\/law-plain .*\(text identical\)/);
  assert.match(stdout, /Done: 0 new, 0 updated, 5 unchanged, 2 skipped, 2 failed/);
  assert.equal(readFileSync(join(dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8"), before);
});

test("a changed page is updated; --only limits the run; --format=txt writes plain text", { skip }, () => {
  const page = join(pageDir, "law-page.html");
  writeFileSync(page, readFileSync(page, "utf-8").replace("Neutralidad de Internet", "Neutralidad de la red"));

  const updated = run(["--only=xa"]);
  assert.match(updated.stdout, /\[ok\] xa\/ley-organica-uno .*\(updated\)/);
  assert.match(updated.stdout, /Done: 0 new, 3 updated, 2 unchanged, 0 skipped, 0 failed/); // three URLs lead to law.html (one via redirect)
  assert.match(readFileSync(join(dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8"), /Neutralidad de la red/);
  assert.doesNotMatch(updated.stdout, /xb\//);

  const txt = run(["--only=xa", "--format=txt", "--force"]);
  assert.match(txt.stdout, /Done: 0 new, 5 updated/);
  assert.ok(!existsSync(join(dataDir, "xa", "texts", "ley-organica-uno.md")), "the old .md must not linger next to the .txt");
  assert.deepEqual(index("xa").map((e) => e.file).filter((f) => !f.endsWith(".txt")), []);
  const plain = readFileSync(join(dataDir, "xa", "texts", "ley-organica-uno.txt"), "utf-8");
  assert.match(plain, /^Ley Orgánica Uno\nSource: http:\/\/127\.0\.0\.1:\d+\/law\.html\nFetched: /);
  assert.doesNotMatch(plain, /^#/m);
});

/* ---------- Regressions found in review ---------- */

test("switching the format without --force rewrites the file instead of keeping a stale 304", { skip }, () => {
  const md = run(["--only=xa"]); // the previous test left .txt files behind
  assert.match(md.stdout, /Done: 0 new, 5 updated/);
  assert.ok(existsSync(join(dataDir, "xa", "texts", "ley-organica-uno.md")));
  assert.ok(!existsSync(join(dataDir, "xa", "texts", "ley-organica-uno.txt")));
  assert.deepEqual(index("xa").map((e) => e.file).filter((f) => !f.endsWith(".md")), []);
});

test("a changed reference URL is refetched, not answered from the old validators", { skip }, () => {
  const file = join(dataDir, "xa", "texts", "index.json");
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
  const victim = join(workDir, "victim.txt");
  writeFileSync(victim, "keep me");
  const file = join(dataDir, "xa", "texts", "index.json");
  const entries = JSON.parse(readFileSync(file, "utf-8"));
  entries.find((e) => e.slug === "law-plain").file = "../../victim.txt";
  writeFileSync(file, JSON.stringify(entries));
  run(["--only=xa", "--format=txt", "--force"]);
  assert.equal(readFileSync(victim, "utf-8"), "keep me");
});

test("cached text of a law that left the dataset is removed, other files are left alone", { skip }, () => {
  const dir = join(dataDir, "xa", "texts");
  writeFileSync(join(dir, "retired-law.md"), "old text");
  writeFileSync(join(dir, "README-by-hand.docx"), "not ours");
  const { stdout } = run(["--only=xa"]);
  assert.match(stdout, /\[gone\] xa\/retired-law\.md/);
  assert.ok(!existsSync(join(dir, "retired-law.md")));
  assert.ok(existsSync(join(dir, "README-by-hand.docx")));
});

test("private and loopback addresses are refused unless explicitly allowed", { skip }, () => {
  const isolated = mkdtempSync(join(tmpdir(), "laws-ssrf-"));
  try {
    const bundle = { jurisdictions: [{ code: "XC", tld: "xc", name: "C", region: "europe", lawCount: 3, laws: [
      { law_name: "Internal", linked_resources: `${server.url}/law.html` },
      { law_name: "Metadata", linked_resources: "http://169.254.169.254/latest/meta-data/" },
      { law_name: "Other scheme", linked_resources: "file:///etc/passwd" },
    ] }] };
    writeFileSync(join(isolated, "index.json"), JSON.stringify(bundle));
    const result = php(["--delay=0", "--timeout=5"], { env: { LAWS_DATA_DIR: isolated } });
    assert.equal(result.status, 0, result.stderr);
    assert.match(result.stdout, /\[fail\] xc\/internal {2}refusing to fetch a private address \(127\.0\.0\.1\)/);
    assert.match(result.stdout, /\[fail\] xc\/metadata {2}refusing to fetch a private address \(169\.254\.169\.254\)/);
    assert.doesNotMatch(result.stdout, /xc\/other-scheme/); // not http(s): never even attempted
    assert.deepEqual(index_of(isolated, "xc").map((e) => e.status), ["error", "error"]);
    assert.ok(!existsSync(join(isolated, "xc", "texts", "internal.md")));
  } finally {
    rmSync(isolated, { recursive: true, force: true });
  }
});
