import { test } from "node:test";
import assert from "node:assert/strict";
import { mkdtempSync, readFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

/** ctx: what is each module's own (CHANGE_COLUMNS, COLUMNS, writeCsv, recordChanges, unrecorded, base, changes, check, P). */
export function defineSideDataRecordMore({ CHANGE_COLUMNS, COLUMNS, writeCsv, recordChanges, unrecorded, base, changes, check, P }) {
  test("record-changes is idempotent: running it again on the same edit adds nothing", () => {
    const dir = mkdtempSync(join(tmpdir(), "changes-twice-"));
    const master = join(dir, "master.csv");
    const before = [{ ...base, country_code: "AA", law_name: "Act", [P.freeField]: "1" }];
    writeCsv(master, COLUMNS, before);
    const committed = readFileSync(master, "utf-8");
    writeCsv(master, COLUMNS, [{ ...before[0], [P.freeField]: "2" }]);
    const first = recordChanges({ since: "HEAD", date: "2026-10-15", masterPath: master, gitShow: () => committed });
    assert.equal(first.entries.length, 1);
    writeCsv(first.changes.path, CHANGE_COLUMNS, first.all);
    const second = recordChanges({ since: "HEAD", date: "2026-10-15", masterPath: master, gitShow: () => committed });
    assert.equal(second.entries.length, 0, "the edit is already in changes.csv");
    assert.equal(second.all.length, 1);
    // Rows repeated by an older run collapse to one.
    writeCsv(first.changes.path, CHANGE_COLUMNS, [...first.all, ...first.all]);
    assert.equal(recordChanges({ since: "HEAD", date: "2026-10-15", masterPath: master, gitShow: () => committed }).all.length, 1);
  });

  test("--check is not fooled by an old entry whose value the field has cycled back to", () => {
    const dir = mkdtempSync(join(tmpdir(), "changes-cycle-"));
    const master = join(dir, "master.csv");
    const row = { ...base, country_code: "AA", law_name: "Act", [P.freeField]: "1" };
    writeCsv(master, COLUMNS, [row]);
    const committedMaster = readFileSync(master, "utf-8");
    // Already recorded, both before `since`: the field went 0 -> 2, then back to 1.
    const oldHistory = [
      { date: "2020-01-01", country_code: "AA", law_name: "Act", field: P.freeField, old_value: "0", new_value: "2" },
      { date: "2021-01-01", country_code: "AA", law_name: "Act", field: P.freeField, old_value: "2", new_value: "1" },
    ];
    writeCsv(join(dir, "changes.csv"), CHANGE_COLUMNS, oldHistory);
    const committedChanges = readFileSync(join(dir, "changes.csv"), "utf-8");
    // Since `since`, the field goes back to "2" — the same value the 2020 row already used — but nobody recorded
    // this new change: changes.csv on disk still only has the two old rows.
    writeCsv(master, COLUMNS, [{ ...row, [P.freeField]: "2" }]);
    const gitShow = (rev, path) => (path.endsWith("changes.csv") ? committedChanges : committedMaster);
    const { entries, addedSince } = recordChanges({ since: "HEAD", date: "2026-10-15", masterPath: master, gitShow });
    assert.equal(entries.length, 1);
    assert.deepEqual(addedSince, [], "nothing was added to changes.csv since the base revision");
    assert.equal(unrecorded(entries, addedSince).length, 1, "the new change back to an old value still needs its own entry");
    // What this guards against: matching against the whole history, not just what changes.csv gained since
    // `since`, would let the 2020 row (same country/law/field/new_value) hide this unrelated, unrecorded change.
    assert.equal(unrecorded(entries, oldHistory).length, 0, "the loose match alone wrongly treats it as already recorded");
  });
}
