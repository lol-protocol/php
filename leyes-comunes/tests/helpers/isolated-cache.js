// A temporary data folder for the cache-texts tests: it holds the index.json the test writes and the texts the run
// downloads, and LAWS_DATA_DIR (`env`) points the PHP script at it, so a test never touches the real data.
import { mkdtempSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

export function isolatedCache(prefix) {
  const dir = mkdtempSync(join(tmpdir(), prefix));
  return {
    dir,
    env: { LAWS_DATA_DIR: dir },
    writeIndex: (bundle) => writeFileSync(join(dir, "index.json"), JSON.stringify(bundle)),
    remove: () => rmSync(dir, { recursive: true, force: true }),
  };
}
