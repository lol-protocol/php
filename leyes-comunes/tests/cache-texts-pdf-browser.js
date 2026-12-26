import { test } from "node:test";
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { existsSync, readdirSync, readFileSync } from "node:fs";
import { join } from "node:path";
import { isolatedCache } from "./helpers/isolated-cache.js";

/** ctx: what is each module's own (php, skip, live, P). */
export function defineCacheTextsPdfBrowser({ php, skip, live, P }) {
  const hasPdftotext = spawnSync("pdftotext", ["-v"]).error === undefined;

  test("a PDF is converted to text with pdftotext; a broken one is skipped", { skip: skip || (hasPdftotext ? false : "pdftotext is not installed") }, () => {
    const iso = isolatedCache("laws-pdf-", P, { xp: [["Law PDF real", `${live.server.url}/law.pdf`], ["Law PDF broken", `${live.server.url}/doc.pdf`]] });
    try {
      const { stdout, status } = php(["--delay=0", "--timeout=5", "--allow-private-hosts"], { env: iso.env });
      assert.equal(status, 0);
      assert.match(stdout, /\[ok\] xp\/law-pdf-real/);
      assert.match(stdout, /\[skip\] xp\/law-pdf-broken {2}PDF documents are not converted/);
      const md = readFileSync(iso.textPath("xp", "law-pdf-real.md"), "utf-8");
      assert.match(md, /Article 6\. The term of protection is the life of the author plus seventy years after death\./);
      assert.ok(!md.includes("%PDF"), "no raw PDF bytes are stored");
    } finally {
      iso.remove();
    }
  });

  test("the address of a PDF that answers with a web page is skipped, not stored as the law", { skip }, () => {
    const iso = isolatedCache("laws-record-", P, { xr: [["Law record", `${live.server.url}/record.pdf`]] });
    try {
      const { stdout } = php(["--delay=0", "--timeout=5", "--allow-private-hosts"], { env: iso.env });
      assert.match(stdout, /\[skip\] xr\/law-record {2}the PDF address answered with a web page/);
      assert.ok(!existsSync(iso.textPath("xr", "law-record.md")));
    } finally {
      iso.remove();
    }
  });

  // The same search as findBrowser() in leyes-comunes/php/cache-texts/browser.php; with none installed the test is skipped.
  const shells = ["/opt/pw-browsers"].flatMap((root) => (existsSync(root) ? readdirSync(root).filter((name) => name.startsWith("chromium_headless_shell-")).map((name) => join(root, name, "chrome-headless-shell-linux64", "chrome-headless-shell")) : []));
  const browserCandidates = [process.env.CHROMIUM, ...shells, "/usr/bin/google-chrome", "/usr/bin/chromium", "/usr/bin/chromium-browser", "/opt/pw-browsers/chromium"].filter(Boolean);
  const hasBrowser = browserCandidates.some((path) => existsSync(path));

  test("--browser renders a page that needs JavaScript; without it the page is skipped", { skip: skip || (hasBrowser ? false : "no Chrome/Chromium found") }, () => {
    const iso = isolatedCache("laws-browser-", P, { xj: [["Ley con JS", `${live.server.url}/js.html`]] });
    try {
      const env = { ...iso.env, CHROMIUM: browserCandidates.find((path) => existsSync(path)) };
      const common = ["--delay=0", "--timeout=10", "--allow-private-hosts"];

      const plain = php(common, { env });
      assert.match(plain.stdout, /\[skip\] xj\/ley-con-js {2}no readable text \(the page probably needs JavaScript\)/);

      const rendered = php([...common, "--browser", "--force"], { env });
      assert.match(rendered.stdout, /\[ok\] xj\/ley-con-js/, rendered.stdout);
      const md = readFileSync(iso.textPath("xj", "ley-con-js.md"), "utf-8");
      assert.match(md, /# Articulo 1/);
      assert.match(md, /El plazo de proteccion dura toda la vida del autor y setenta anos mas\./);
      assert.ok(!md.includes("<script"), "no script is stored");
    } finally {
      iso.remove();
    }
  });
}
