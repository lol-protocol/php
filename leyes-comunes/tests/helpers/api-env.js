// Shared by the API tests: the PHP servers (a module as-is, and a sandbox copy) and a fetch shortcut.
import { after, before } from "node:test";
import { cpSync, mkdirSync, mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { hasPhp, startPhpServer } from "./php-server.js";

/**
 * Set once the servers are up, so read them inside a test: `real` serves the module as-is; `sandbox`, a copy of api.php
 * with the throw-away data folder `sandboxDir` (texts endpoints).
 */
export function createApiEnv(root, P) {
  const env = {
    root,
    skip: hasPhp ? false : "php is not installed",
    get: (base, query, init) => fetch(`${base.url}/api.php?${query}`, init),
  };

  before(async () => {
    if (!hasPhp) return;
    env.real = await startPhpServer(root);

    env.sandboxDir = mkdtempSync(join(tmpdir(), "laws-api-"));
    cpSync(join(root, "api.php"), join(env.sandboxDir, "api.php"));
    cpSync(join(root, "api"), join(env.sandboxDir, "api"), { recursive: true }); // api.php loads its pieces from api/
    const xa = join(env.sandboxDir, P.bundleKey, "cache", "xa");
    mkdirSync(join(xa, "texts"), { recursive: true });
    writeFileSync(join(xa, "texts", "index.json"), '[{"slug":"demo-law","status":"ok","file":"demo-law.md"}]\n');
    writeFileSync(join(xa, "texts", "demo-law.md"), "---\nsource: \"x\"\n---\n\n# Demo\n\nTexto con acentos: protección.\n");
    writeFileSync(join(xa, "texts", "plain-law.txt"), "Plain text law\n");
    mkdirSync(join(env.sandboxDir, P.bundleKey, "built", "xb"), { recursive: true });
    env.sandbox = await startPhpServer(env.sandboxDir);
  });

  after(async () => {
    await env.real?.stop();
    await env.sandbox?.stop();
    if (env.sandboxDir) rmSync(env.sandboxDir, { recursive: true, force: true });
  });
  return env;
}
