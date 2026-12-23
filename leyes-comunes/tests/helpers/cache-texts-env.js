// Shared by the cache-texts tests: a module's script, a runner for it and the fixture server with its data folder.
import { after, before } from "node:test";
import { spawnSync } from "node:child_process";
import { cpSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { fileURLToPath } from "node:url";
import { bundleOf } from "./isolated-cache.js";
import { hasPhp, startPhpServer } from "./php-server.js";

/**
 * @param {string} root the module's folder
 * @param {object} P    its tests/helpers/profile.js
 * `server`, `workDir`, `pageDir` and `dataDir` are set once the fixture server is up: read them inside a test.
 */
export function createCacheTextsEnv(root, P) {
  const fixtures = fileURLToPath(new URL("../fixtures", import.meta.url));
  const script = join(root, "scripts", "cache-texts.php");
  const php = (args, { input, env: vars } = {}) => spawnSync("php", [script, ...args], { encoding: "utf-8", input, env: { ...process.env, ...vars } });
  const readIndex = (dir, tld) => JSON.parse(readFileSync(join(dir, tld, "texts", "index.json"), "utf-8"));
  const env = {
    root,
    fixtures,
    script,
    php,
    readIndex,
    skip: hasPhp ? false : "php is not installed",
    run: (extra = []) => php(["--delay=0", "--timeout=5", "--allow-private-hosts", ...extra], { env: { LAWS_DATA_DIR: env.dataDir } }),
    index: (tld) => readIndex(env.dataDir, tld),
  };

  before(async () => {
    if (!hasPhp) return;
    env.workDir = mkdtempSync(join(tmpdir(), "laws-cache-"));
    env.pageDir = join(env.workDir, "pages");
    env.dataDir = join(env.workDir, "data");
    mkdirSync(env.pageDir);
    mkdirSync(env.dataDir);
    cpSync(join(fixtures, "law-page.html"), join(env.pageDir, "law-page.html"));
    env.server = await startPhpServer(env.pageDir, { router: join(fixtures, "router.php"), env: { FIXTURE_DIR: env.pageDir } });
    writeFileSync(join(env.dataDir, "index.json"), JSON.stringify(fixtureBundle(env.server.url, P)));
  });

  after(async () => {
    await env.server?.stop();
    if (env.workDir) rmSync(env.workDir, { recursive: true, force: true });
  });
  return env;
}

const fixtureBundle = (baseUrl, P) =>
  bundleOf(P, {
    xa: [
      ["Ley Orgánica Uno", `${baseUrl}/law.html`],
      ["Law Redirect", `${baseUrl}/redirect`],
      ["Law Plain", `${baseUrl}/plain.txt`],
      ["Law Latin1 Ñandú", `${baseUrl}/latin1.html`],
      ["Ley Orgánica Uno", `${baseUrl}/law.html`],
    ],
    xb: [
      ["Law PDF", `${baseUrl}/doc.pdf`],
      ["Law Empty", `${baseUrl}/empty.html`],
      ["Law Forbidden", `${baseUrl}/forbidden`],
      ["Law Down", "http://127.0.0.1:9/nothing"],
    ],
  });
