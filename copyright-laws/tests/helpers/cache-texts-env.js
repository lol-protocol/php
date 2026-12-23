// Shared by the cache-texts tests: the script, a runner for it and the fixture server with its data folder.
import { after, before } from "node:test";
import { spawnSync } from "node:child_process";
import { cpSync, mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { hasPhp, startPhpServer } from "../../../leyes-comunes/tests/helpers/php-server.js";
import { P } from "./profile.js";

export const root = join(dirname(fileURLToPath(import.meta.url)), "..", "..");
export const fixtures = join(root, "tests", "fixtures");
export const script = join(root, "scripts", "cache-texts.php");
export const skip = hasPhp ? false : "php is not installed";

export const php = (args, { input, env } = {}) =>
  spawnSync("php", [script, ...args], { encoding: "utf-8", input, env: { ...process.env, ...env } });

/* ---------- Full flow against a local fixture server ---------- */

export let server;
export let workDir;
export let dataDir;
export let pageDir;

before(async () => {
  if (!hasPhp) return;
  workDir = mkdtempSync(join(tmpdir(), "laws-cache-"));
  pageDir = join(workDir, "pages");
  dataDir = join(workDir, "data");
  mkdirSync(pageDir);
  mkdirSync(dataDir);
  cpSync(join(fixtures, "law-page.html"), join(pageDir, "law-page.html"));
  server = await startPhpServer(pageDir, { router: join(fixtures, "router.php"), env: { FIXTURE_DIR: pageDir } });

  const law = (law_name, path) => ({ law_name, [P.urlField]: `${server.url}${path}` });
  const bundle = {
    [P.bundleKey]: [
      { code: "XA", tld: "xa", name: "A", region: "europe", lawCount: 5, laws: [
        law("Ley Orgánica Uno", "/law.html"),
        law("Law Redirect", "/redirect"),
        law("Law Plain", "/plain.txt"),
        law("Law Latin1 Ñandú", "/latin1.html"),
        law("Ley Orgánica Uno", "/law.html"),
      ] },
      { code: "XB", tld: "xb", name: "B", region: "europe", lawCount: 4, laws: [
        law("Law PDF", "/doc.pdf"),
        law("Law Empty", "/empty.html"),
        law("Law Forbidden", "/forbidden"),
        { law_name: "Law Down", [P.urlField]: "http://127.0.0.1:9/nothing" },
      ] },
    ],
  };
  writeFileSync(join(dataDir, "index.json"), JSON.stringify(bundle));
});

after(async () => {
  await server?.stop();
  if (workDir) rmSync(workDir, { recursive: true, force: true });
});

export const run = (extra = []) => php(["--delay=0", "--timeout=5", "--allow-private-hosts", ...extra], { env: { LAWS_DATA_DIR: dataDir } });
export const index = (tld) => JSON.parse(readFileSync(join(dataDir, tld, "texts", "index.json"), "utf-8"));

export const readIndex = (dir, tld) => JSON.parse(readFileSync(join(dir, tld, "texts", "index.json"), "utf-8"));
