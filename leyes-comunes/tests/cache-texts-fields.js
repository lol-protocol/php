import { before, test } from "node:test";
import assert from "node:assert/strict";
import { createHash } from "node:crypto";
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

/** ctx: what is each module's own (index, index_of, php, run, skip, live, P). */
export function defineCacheTextsFields({ index, index_of, php, run, skip, live, P }) {
  test("--field-sources also downloads the per-field URLs of field_sources.csv, once per distinct URL", { skip }, () => {
    const isolated = mkdtempSync(join(tmpdir(), "laws-fields-"));
    try {
      const main = `${live.server.url}/law.html`;
      const other = `${live.server.url}/plain.txt`;
      const bundle = { [P.bundleKey]: [{ code: "XF", tld: "xf", name: "F", region: "europe", lawCount: 2, laws: [
        { law_name: "Ley, con coma", [P.urlField]: main },
        { law_name: "Sin enlace", [P.urlField]: "" },
      ] }] };
      writeFileSync(join(isolated, "index.json"), JSON.stringify(bundle));
      // field_sources.csv points at its URLs by source_id; source_urls.csv stores each URL once (id = first 10 hex of its sha1).
      const sources = [
        ["XF", "Ley, con coma", "protection_type", other],
        ["XF", "Ley, con coma", "term", other],
        ["XF", "Ley, con coma", "title", main],
        ["XF", "Ley, con coma", "authority", "file:///etc/passwd"],
        ["XF", "Sin enlace", "term", other],
        ["XZ", "Otra ley", "term", other],
      ];
      const id = (url) => createHash("sha1").update(url).digest("hex").slice(0, 10);
      const quote = (v) => (/[",\n]/.test(v) ? `"${v.replace(/"/g, '""')}"` : v);
      writeFileSync(join(isolated, "field_sources.csv"), [
        "country_code,law_name,field,source_id,confidence,checked",
        ...sources.map(([code, law, field, url]) => [code, quote(law), field, id(url), "high", "2026-10-22"].join(",")),
      ].join("\n") + "\n");
      writeFileSync(join(isolated, "source_urls.csv"), [
        "source_id,url",
        ...[...new Set(sources.map((s) => s[3]))].map((url) => `${id(url)},${url}`),
      ].join("\n") + "\n");
      const env = { LAWS_DATA_DIR: isolated };
      const common = ["--delay=0", "--timeout=5", "--allow-private-hosts"];

      const plain = php([...common], { env });
      assert.match(plain.stdout, /Done: 1 new, 0 updated, 0 unchanged, 0 skipped, 0 failed/); // without the flag: as before
      assert.equal(index_of(isolated, "xf").length, 1);

      const plan = php([...common, "--field-sources", "--dry-run"], { env }).stdout;
      const slug = /\[plan\] xf\/(ley-con-coma--[0-9a-f]{8})\.md/.exec(plan)?.[1];
      assert.ok(slug, plan);
      assert.equal(plan.match(/\[plan\]/g).length, 3); // reference URL + the plain.txt page of each law; not the repeated, file:// or other-country rows
      assert.match(plan, /\[plan\] xf\/sin-enlace--[0-9a-f]{8}\.md/);

      const run = php([...common, "--field-sources"], { env });
      assert.match(run.stdout, /Done: 2 new, 0 updated, 1 unchanged, 0 skipped, 0 failed/);
      const md = readFileSync(join(isolated, "xf", "texts", `${slug}.md`), "utf-8");
      assert.match(md, new RegExp(`^---\\nsource: ${JSON.stringify(other).replace(/[/.]/g, "\\$&")}\\nlaw: "Ley, con coma \\(protection_type, term\\)"`));
      assert.equal(index_of(isolated, "xf").length, 3);

      // Without the flag the extra files are treated as gone, like any text that left the dataset.
      const back = php([...common], { env });
      assert.match(back.stdout, new RegExp(`\\[gone\\] xf/${slug}\\.md`));
      assert.ok(!existsSync(join(isolated, "xf", "texts", `${slug}.md`)));
    } finally {
      rmSync(isolated, { recursive: true, force: true });
    }
  });

  test("--field-sources: a row without law_name belongs to the only law of its country, and to none when there are several", { skip }, () => {
    const isolated = mkdtempSync(join(tmpdir(), "laws-fields-single-"));
    try {
      const other = `${live.server.url}/plain.txt`;
      const bundle = { [P.bundleKey]: [
        { code: "XS", tld: "xs", name: "S", region: "europe", lawCount: 1, laws: [{ law_name: "Ley única", [P.urlField]: `${live.server.url}/law.html` }] },
        { code: "XM", tld: "xm", name: "M", region: "europe", lawCount: 2, laws: [
          { law_name: "Ley uno", [P.urlField]: `${live.server.url}/law.html` },
          { law_name: "Ley dos", [P.urlField]: "" },
        ] },
      ] };
      writeFileSync(join(isolated, "index.json"), JSON.stringify(bundle));
      const rows = [["XS", "", "term"], ["XS", "", "penalties"], ["XM", "", "term"], ["XM", "Ley dos", "term"]];
      const id = createHash("sha1").update(other).digest("hex").slice(0, 10);
      writeFileSync(join(isolated, "field_sources.csv"), [
        "country_code,law_name,field,source_id,confidence,checked",
        ...rows.map(([code, law, field]) => [code, law, field, id, "high", "2026-10-22"].join(",")),
      ].join("\n") + "\n");
      writeFileSync(join(isolated, "source_urls.csv"), `source_id,url\n${id},${other}\n`);
      const plan = php(["--delay=0", "--dry-run", "--field-sources"], { env: { LAWS_DATA_DIR: isolated } }).stdout;
      assert.match(plan, /\[plan\] xs\/ley-unica--[0-9a-f]{8}\.md/); // the nameless row reaches the only law of XS
      assert.equal((plan.match(/\[plan\] xs\//g) ?? []).length, 2); // main page + plain.txt once (two fields, one URL)
      assert.match(plan, /\[plan\] xm\/ley-dos--[0-9a-f]{8}\.md/); // the named row is matched by name
      assert.equal((plan.match(/\[plan\] xm\//g) ?? []).length, 2); // main page of "Ley uno" + "Ley dos"; the nameless row is ambiguous, so skipped
    } finally {
      rmSync(isolated, { recursive: true, force: true });
    }
  });

  // The same search as findBrowser() in leyes-comunes/cache-texts-core.php; with none installed the test is skipped.
}
