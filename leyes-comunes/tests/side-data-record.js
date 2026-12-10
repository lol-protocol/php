import { test } from "node:test";
import assert from "node:assert/strict";
import { mkdtempSync, readFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";

/** ctx: what is each module's own (CHANGE_COLUMNS, COLUMNS, diffRecords, loadSide, writeCsv, writeSources, recordChanges, unrecorded, writeRecorded, base, changes, check, sources, P). */
export function defineSideDataRecord({ CHANGE_COLUMNS, COLUMNS, diffRecords, loadSide, writeCsv, writeSources, recordChanges, unrecorded, writeRecorded, base, changes, check, sources, P }) {
  test("diffRecords reports changed fields, renames, additions and removals", () => {
    const a = { ...base, country_code: "AA", law_name: "Old Act", [P.freeField]: "1", confidence: "low" };
    const b = { ...base, country_code: "BB", law_name: "Gone Act" };
    const after = [
      { ...a, law_name: "New Act", [P.freeField]: "2", confidence: "high" }, // renamed + changed; confidence is bookkeeping
      { ...base, country_code: "CC", law_name: "Fresh Act" },
    ];
    const entries = diffRecords([a, b], after, "2026-10-15");
    const fields = entries.map((e) => `${e.country_code}:${e.field}:${e.new_value}`);
    assert.deepEqual(fields.sort(), ["AA:law_name:New Act", `AA:${P.freeField}:2`, "BB:row:removed", "CC:row:added"].sort());
    assert.ok(entries.every((e) => e.date === "2026-10-15"));
    // A column that one side lacks (added later) is not a change.
    const { notes, ...withoutNotes } = a;
    assert.deepEqual(diffRecords([withoutNotes], [{ ...a, notes: "new" }], "2026-10-15"), []);
  });

  test("record-changes appends the diff and moves history and sources to a renamed law", () => {
    const dir = mkdtempSync(join(tmpdir(), "changes-"));
    const master = join(dir, "master.csv");
    const before = [{ ...base, country_code: "AA", law_name: "Old Act", [P.freeField]: "1" }];
    writeCsv(master, COLUMNS, before);
    const committed = readFileSync(master, "utf-8");
    writeCsv(master, COLUMNS, [{ ...before[0], law_name: "New Act", [P.freeField]: "2" }]);
    writeCsv(join(dir, "changes.csv"), CHANGE_COLUMNS, [
      { date: "2026-01-01", country_code: "AA", law_name: "Old Act", field: "notes", old_value: "", new_value: "x" },
    ]);
    writeSources(master, [
      { country_code: "AA", law_name: "Old Act", field: "notes", url: "https://example.org/", confidence: "low", checked: "2026-01-01" },
    ]);
    const { entries, all, sources: side } = recordChanges({ since: "HEAD", date: "2026-10-15", masterPath: master, gitShow: () => committed });
    assert.equal(entries.length, 2);
    assert.deepEqual(all.map((e) => `${e.date} ${e.law_name} ${e.field}`), [
      "2026-01-01 New Act notes",
      "2026-10-15 New Act law_name",
      `2026-10-15 New Act ${P.freeField}`,
    ]);
    assert.equal(side.rows[0].law_name, "New Act");
    assert.equal(loadSide(master, "missing.csv", ["a"]).rows.length, 0, "a missing side file is an empty table");
  });

  test("writeRecorded saves changes.csv and moves field_sources.csv to the renamed law (the step the CLI runs after a rename)", () => {
    const dir = mkdtempSync(join(tmpdir(), "changes-write-"));
    const master = join(dir, "master.csv");
    const before = [{ ...base, country_code: "AA", law_name: "Old Act", fair_use_exceptions: "1" }];
    writeCsv(master, COLUMNS, before);
    const committed = readFileSync(master, "utf-8");
    writeCsv(master, COLUMNS, [{ ...before[0], law_name: "New Act" }]);
    writeCsv(join(dir, "changes.csv"), CHANGE_COLUMNS, []);
    writeSources(master, [
      { country_code: "AA", law_name: "Old Act", field: "notes", url: "https://example.org/", confidence: "low", checked: "2026-01-01" },
    ]);
    writeRecorded(recordChanges({ since: "HEAD", date: "2026-10-15", masterPath: master, gitShow: () => committed }));
    assert.match(readFileSync(join(dir, "changes.csv"), "utf-8"), /New Act,law_name,Old Act,New Act/);
    const sourcesFile = readFileSync(join(dir, "field_sources.csv"), "utf-8");
    assert.match(sourcesFile, /AA,New Act,notes,/);
    assert.doesNotMatch(sourcesFile, /Old Act/);
  });

  test("--check names the differences that changes.csv does not record", () => {
    const row = { ...base, country_code: "AA", law_name: "Act", [P.freeField]: "1" };
    const edited = [{ ...row, [P.freeField]: "2" }];
    const entries = diffRecords([row], edited, "2026-10-15");
    assert.equal(entries.length, 1);
    assert.deepEqual(unrecorded(entries, []).map((e) => e.field), [P.freeField]);
    const recorded = [{ date: "2026-10-15", country_code: "AA", law_name: "Act", field: P.freeField, old_value: "1", new_value: "2" }];
    assert.deepEqual(unrecorded(entries, recorded), []);
    // Another value of the same field is not the edit that was made.
    assert.equal(unrecorded(entries, [{ ...recorded[0], new_value: "3" }]).length, 1);
  });
}
