import { test } from "node:test";
import assert from "node:assert/strict";
import { existsSync, readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";

/** `env` is the module's tests/helpers/cache-texts-env.js. */
export function defineCacheTextsRun(env) {
  const { index, run, skip } = env; // env.dataDir and env.pageDir are set once the files are ready: read them when used
  test("--dry-run lists the plan without touching the network or disk", { skip }, () => {
    const { stdout, status } = run(["--dry-run"]);
    assert.equal(status, 0);
    assert.match(stdout, /\[plan\] xa\/ley-organica-uno\.md/);
    assert.match(stdout, /\[plan\] xa\/ley-organica-uno-2\.md/); // duplicate names get a numeric suffix
    assert.match(stdout, /\[plan\] xa\/law-latin1-nandu\.md/); // accents are transliterated
    assert.ok(!existsSync(join(env.dataDir, "xa", "texts")));
  });

  test("first run stores text only; skipped and failed pages are reported", { skip }, () => {
    const { stdout, status } = run();
    assert.equal(status, 0, stdout);
    assert.match(stdout, /Done: 5 new, 0 updated, 0 unchanged, 2 skipped, 2 failed/);
    assert.match(stdout, /\[skip\] xb\/law-pdf {2}PDF documents are not converted/);
    assert.match(stdout, /\[skip\] xb\/law-empty {2}no readable text/);
    assert.match(stdout, /\[fail\] xb\/law-forbidden {2}HTTP 403/);
    assert.match(stdout, /\[fail\] xb\/law-down/);

    const md = readFileSync(join(env.dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8");
    assert.match(md, /^---\nsource: "http:\/\/127\.0\.0\.1:\d+\/law\.html"\nlaw: "Ley Orgánica Uno"\ntitle: "Ley Orgánica 3\/2018 – AEPD"\nfetched: "\d{4}-\d\d-\d\dT[\d:]+Z"\n---\n\n# Ley Orgánica/);
    assert.ok(!/<[a-z!/]/i.test(md), "no HTML tags may be stored");

    const latin1 = readFileSync(join(env.dataDir, "xa", "texts", "law-latin1-nandu.md"), "utf-8");
    assert.match(latin1, /Información personal niño año/); // iso-8859-1 page converted to UTF-8
    assert.ok(existsSync(join(env.dataDir, "xa", "texts", "law-redirect.md"))); // 302 followed

    const entries = index("xa");
    assert.equal(entries.length, 5);
    assert.deepEqual(entries.map((e) => e.status), ["ok", "ok", "ok", "ok", "ok"]);
    assert.match(entries.find((e) => e.slug === "ley-organica-uno").etag, /^"[0-9a-f]{32}"$/);
    assert.deepEqual(index("xb").map((e) => `${e.slug}:${e.status}`), ["law-down:error", "law-empty:skipped", "law-forbidden:error", "law-pdf:skipped"]);
    assert.ok(!existsSync(join(env.dataDir, "xb", "texts", "law-pdf.md")));
  });

  test("second run revalidates: 304 or identical text, nothing rewritten", { skip }, () => {
    const before = readFileSync(join(env.dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8");
    const { stdout } = run();
    assert.match(stdout, /\[same\] xa\/ley-organica-uno {2}\(304 not modified\)/);
    assert.match(stdout, /\[same\] xa\/law-plain .*\(text identical\)/);
    assert.match(stdout, /Done: 0 new, 0 updated, 5 unchanged, 2 skipped, 2 failed/);
    assert.equal(readFileSync(join(env.dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8"), before);
  });

  test("a 304 clears the error of an earlier failed run", { skip }, () => {
    const file = join(env.dataDir, "xa", "texts", "index.json");
    const entries = index("xa").map((e) => ({ ...e, lastError: "HTTP 503" }));
    writeFileSync(file, JSON.stringify(entries));
    const { stdout } = run(["--only=xa"]);
    assert.match(stdout, /ley-organica-uno {2}\(304 not modified\)/);
    assert.deepEqual(index("xa").filter((e) => "lastError" in e), []);
  });

  test("a changed page is updated; --only limits the run; --format=txt writes plain text", { skip }, () => {
    const page = join(env.pageDir, "law-page.html");
    writeFileSync(page, readFileSync(page, "utf-8").replace("Neutralidad de Internet", "Neutralidad de la red"));

    const updated = run(["--only=xa"]);
    assert.match(updated.stdout, /\[ok\] xa\/ley-organica-uno .*\(updated\)/);
    assert.match(updated.stdout, /Done: 0 new, 3 updated, 2 unchanged, 0 skipped, 0 failed/); // three URLs lead to law.html (one via redirect)
    assert.match(readFileSync(join(env.dataDir, "xa", "texts", "ley-organica-uno.md"), "utf-8"), /Neutralidad de la red/);
    assert.doesNotMatch(updated.stdout, /xb\//);

    const txt = run(["--only=xa", "--format=txt", "--force"]);
    assert.match(txt.stdout, /Done: 0 new, 5 updated/);
    assert.ok(!existsSync(join(env.dataDir, "xa", "texts", "ley-organica-uno.md")), "the old .md must not linger next to the .txt");
    assert.deepEqual(index("xa").map((e) => e.file).filter((f) => !f.endsWith(".txt")), []);
    const plain = readFileSync(join(env.dataDir, "xa", "texts", "ley-organica-uno.txt"), "utf-8");
    assert.match(plain, /^Ley Orgánica Uno\nSource: http:\/\/127\.0\.0\.1:\d+\/law\.html\nFetched: /);
    assert.doesNotMatch(plain, /^#/m);
  });
}
