// Shared by the API tests: the PHP servers (this module as-is, and a sandbox copy) and a fetch shortcut.
import { after, before } from "node:test";
import { cpSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { hasPhp, startPhpServer } from "../../../leyes-comunes/tests/helpers/php-server.js";
import { P } from "./profile.js";

export const root = join(dirname(fileURLToPath(import.meta.url)), "..", "..");
export const skip = hasPhp ? false : "php is not installed";

export let real; // serves this module as-is
export let sandbox; // serves a copy of api.php with a throw-away data folder (texts endpoints)
export let sandboxDir;

before(async () => {
  if (!hasPhp) return;
  real = await startPhpServer(root);

  sandboxDir = mkdtempSync(join(tmpdir(), "laws-api-"));
  cpSync(join(root, "api.php"), join(sandboxDir, "api.php"));
  cpSync(join(root, "api"), join(sandboxDir, "api"), { recursive: true }); // api.php loads its pieces from api/
  const xa = join(sandboxDir, P.bundleKey, "cache", "xa");
  mkdirSync(join(xa, "texts"), { recursive: true });
  writeFileSync(join(xa, "texts", "index.json"), '[{"slug":"demo-law","status":"ok","file":"demo-law.md"}]\n');
  writeFileSync(join(xa, "texts", "demo-law.md"), "---\nsource: \"x\"\n---\n\n# Demo\n\nTexto con acentos: protección.\n");
  writeFileSync(join(xa, "texts", "plain-law.txt"), "Plain text law\n");
  mkdirSync(join(sandboxDir, P.bundleKey, "built", "xb"), { recursive: true });
  sandbox = await startPhpServer(sandboxDir);
});

after(async () => {
  await real?.stop();
  await sandbox?.stop();
  if (sandboxDir) rmSync(sandboxDir, { recursive: true, force: true });
});

export const get = (base, query, init) => fetch(`${base.url}/api.php?${query}`, init);
