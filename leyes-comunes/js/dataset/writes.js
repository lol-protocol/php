// What to write to disk (and what is left over there) for a set of built artifacts.
import { existsSync, readFileSync, readdirSync } from "node:fs";
import { join } from "node:path";
import { BUNDLE_FILE, SCHEMA_VERSION } from "./names.js";

const statusOf = (current, content) => (current === null ? "new" : current === content ? "same" : "changed");

export function createWrites({ bundleKey, COLUMNS, BUILT_DIR, MODULE }) {
  function renderBundle({ version, [bundleKey]: units }, existingText) {
    let generatedAt = new Date().toISOString();
    if (existingText) {
      try {
        const previous = JSON.parse(existingText);
        if (previous.version === version && previous.generatedAt) generatedAt = previous.generatedAt;
      } catch {
        // unreadable previous bundle: fall through and stamp a fresh date
      }
    }
    return `${JSON.stringify({ module: MODULE, schema: SCHEMA_VERSION, version, generatedAt, columns: COLUMNS, [bundleKey]: units })}\n`;
  }

  function planWrites(artifacts, builtDir = BUILT_DIR) {
    const read = (rel) => {
      const path = join(builtDir, rel);
      return existsSync(path) ? readFileSync(path, "utf-8") : null;
    };
    const plan = [...artifacts.files].map(([rel, content]) => ({ rel, content, status: statusOf(read(rel), content) }));
    const bundleText = renderBundle(artifacts.bundle, read(BUNDLE_FILE));
    plan.push({ rel: BUNDLE_FILE, content: bundleText, status: statusOf(read(BUNDLE_FILE), bundleText) });
    return plan;
  }

  function findOrphans(artifacts, builtDir = BUILT_DIR) {
    const expected = new Set(artifacts[bundleKey].map((u) => u.tld));
    return readdirSync(builtDir, { withFileTypes: true })
      .filter((d) => d.isDirectory() && /^[a-z]{2}$/.test(d.name) && !expected.has(d.name))
      .map((d) => d.name);
  }

  return { planWrites, findOrphans };
}
