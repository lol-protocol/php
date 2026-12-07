import { after, test } from "node:test";
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { existsSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

/** ctx: what is each module's own (index, php, root, script, skip, live, P). */
export function defineCacheTextsPdfBrowser({ index, php, root, script, skip, live, P }) {
  const hasPdftotext = spawnSync("pdftotext", ["-v"]).error === undefined;

  test("a PDF is converted to text with pdftotext; a broken one is skipped", { skip: skip || (hasPdftotext ? false : "pdftotext is not installed") }, () => {
    const isolated = mkdtempSync(join(tmpdir(), "laws-pdf-"));
    try {
      const bundle = { [P.bundleKey]: [{ code: "XP", tld: "xp", name: "P", region: "europe", lawCount: 2, laws: [
        { law_name: "Law PDF real", [P.urlField]: `${live.server.url}/law.pdf` },
        { law_name: "Law PDF broken", [P.urlField]: `${live.server.url}/doc.pdf` },
      ] }] };
      writeFileSync(join(isolated, "index.json"), JSON.stringify(bundle));
      const { stdout, status } = php(["--delay=0", "--timeout=5", "--allow-private-hosts"], { env: { LAWS_DATA_DIR: isolated } });
      assert.equal(status, 0);
      assert.match(stdout, /\[ok\] xp\/law-pdf-real/);
      assert.match(stdout, /\[skip\] xp\/law-pdf-broken {2}PDF documents are not converted/);
      const md = readFileSync(join(isolated, "xp", "texts", "law-pdf-real.md"), "utf-8");
      assert.match(md, /Article 6\. The term of protection is the life of the author plus seventy years after death\./);
      assert.ok(!md.includes("%PDF"), "no raw PDF bytes are stored");
    } finally {
      rmSync(isolated, { recursive: true, force: true });
    }
  });

  const shells = ["/opt/pw-browsers"].flatMap((root) => (existsSync(root) ? readdirSync(root).filter((name) => name.startsWith("chromium_headless_shell-")).map((name) => join(root, name, "chrome-headless-shell-linux64", "chrome-headless-shell")) : []));
  const browserCandidates = [process.env.CHROMIUM, ...shells, "/usr/bin/google-chrome", "/usr/bin/chromium", "/usr/bin/chromium-browser", "/opt/pw-browsers/chromium"].filter(Boolean);
  const hasBrowser = browserCandidates.some((path) => existsSync(path));

  test("--browser renders a page that needs JavaScript; without it the page is skipped", { skip: skip || (hasBrowser ? false : "no Chrome/Chromium found") }, () => {
    const isolated = mkdtempSync(join(tmpdir(), "laws-browser-"));
    try {
      const bundle = { [P.bundleKey]: [{ code: "XJ", tld: "xj", name: "J", region: "europe", lawCount: 1, laws: [
        { law_name: "Ley con JS", [P.urlField]: `${live.server.url}/js.html` },
      ] }] };
      writeFileSync(join(isolated, "index.json"), JSON.stringify(bundle));
      const env = { LAWS_DATA_DIR: isolated, CHROMIUM: browserCandidates.find((path) => existsSync(path)) };
      const common = ["--delay=0", "--timeout=10", "--allow-private-hosts"];

      const plain = php(common, { env });
      assert.match(plain.stdout, /\[skip\] xj\/ley-con-js {2}no readable text \(the page probably needs JavaScript\)/);

      const rendered = php([...common, "--browser", "--force"], { env });
      assert.match(rendered.stdout, /\[ok\] xj\/ley-con-js/, rendered.stdout);
      const md = readFileSync(join(isolated, "xj", "texts", "ley-con-js.md"), "utf-8");
      assert.match(md, /# Articulo 1/);
      assert.match(md, /El plazo de proteccion dura toda la vida del autor y setenta anos mas\./);
      assert.ok(!md.includes("<script"), "no script is stored");
    } finally {
      rmSync(isolated, { recursive: true, force: true });
    }
  });
}
