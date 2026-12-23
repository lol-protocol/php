import { test } from "node:test";
import assert from "node:assert/strict";
import { existsSync, readFileSync } from "node:fs";
import { isolatedCache } from "./helpers/isolated-cache.js";

/** ctx: what is each module's own (readIndex, php, skip, live, P). */
export function defineCacheTextsFields({ readIndex, php, skip, live, P }) {
  test("--field-sources also downloads the per-field URLs of field_sources.csv, once per distinct URL", { skip }, () => {
    const main = `${live.server.url}/law.html`;
    const other = `${live.server.url}/plain.txt`;
    const iso = isolatedCache("laws-fields-", P, { xf: [["Ley, con coma", main], ["Sin enlace", ""]] });
    try {
      iso.writeSources([
        ["XF", "Ley, con coma", "protection_type", other],
        ["XF", "Ley, con coma", "term", other],
        ["XF", "Ley, con coma", "title", main],
        ["XF", "Ley, con coma", "authority", "file:///etc/passwd"],
        ["XF", "Sin enlace", "term", other],
        ["XZ", "Otra ley", "term", other],
      ]);
      const env = iso.env;
      const common = ["--delay=0", "--timeout=5", "--allow-private-hosts"];

      const plain = php([...common], { env });
      assert.match(plain.stdout, /Done: 1 new, 0 updated, 0 unchanged, 0 skipped, 0 failed/); // without the flag: as before
      assert.equal(readIndex(iso.dir, "xf").length, 1);

      const plan = php([...common, "--field-sources", "--dry-run"], { env }).stdout;
      const slug = /\[plan\] xf\/(ley-con-coma--[0-9a-f]{8})\.md/.exec(plan)?.[1];
      assert.ok(slug, plan);
      assert.equal(plan.match(/\[plan\]/g).length, 3); // reference URL + the plain.txt page of each law; not the repeated, file:// or other-country rows
      assert.match(plan, /\[plan\] xf\/sin-enlace--[0-9a-f]{8}\.md/);

      const run = php([...common, "--field-sources"], { env });
      assert.match(run.stdout, /Done: 2 new, 0 updated, 1 unchanged, 0 skipped, 0 failed/);
      const md = readFileSync(iso.textPath("xf", `${slug}.md`), "utf-8");
      assert.match(md, new RegExp(`^---\\nsource: ${JSON.stringify(other).replace(/[/.]/g, "\\$&")}\\nlaw: "Ley, con coma \\(protection_type, term\\)"`));
      assert.equal(readIndex(iso.dir, "xf").length, 3);

      // Without the flag the extra files are treated as gone, like any text that left the dataset.
      const back = php([...common], { env });
      assert.match(back.stdout, new RegExp(`\\[gone\\] xf/${slug}\\.md`));
      assert.ok(!existsSync(iso.textPath("xf", `${slug}.md`)));
    } finally {
      iso.remove();
    }
  });

  test("--field-sources: a row without law_name belongs to the only law of its country, and to none when there are several", { skip }, () => {
    const page = `${live.server.url}/law.html`;
    const other = `${live.server.url}/plain.txt`;
    const iso = isolatedCache("laws-fields-single-", P, { xs: [["Ley única", page]], xm: [["Ley uno", page], ["Ley dos", ""]] });
    try {
      iso.writeSources([["XS", "", "term", other], ["XS", "", "penalties", other], ["XM", "", "term", other], ["XM", "Ley dos", "term", other]]);
      const plan = php(["--delay=0", "--dry-run", "--field-sources"], { env: iso.env }).stdout;
      assert.match(plan, /\[plan\] xs\/ley-unica--[0-9a-f]{8}\.md/); // the nameless row reaches the only law of XS
      assert.equal((plan.match(/\[plan\] xs\//g) ?? []).length, 2); // main page + plain.txt once (two fields, one URL)
      assert.match(plan, /\[plan\] xm\/ley-dos--[0-9a-f]{8}\.md/); // the named row is matched by name
      assert.equal((plan.match(/\[plan\] xm\//g) ?? []).length, 2); // main page of "Ley uno" + "Ley dos"; the nameless row is ambiguous, so skipped
    } finally {
      iso.remove();
    }
  });
}
