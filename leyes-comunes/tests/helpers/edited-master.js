// A temporary master CSV with one law, as committed and as edited since, for the tests of record-changes.
import { mkdtempSync, readFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

/** `patch` is what the edit changes of `row`. `options` is what recordChanges() takes to compare the edit with the commit. */
export function editedMaster({ COLUMNS, writeCsv }, row, patch) {
  const dir = mkdtempSync(join(tmpdir(), "changes-"));
  const master = join(dir, "master.csv");
  writeCsv(master, COLUMNS, [row]);
  const committed = readFileSync(master, "utf-8");
  writeCsv(master, COLUMNS, [{ ...row, ...patch }]);
  return { dir, master, committed, options: { since: "HEAD", date: "2026-10-15", masterPath: master, gitShow: () => committed } };
}
