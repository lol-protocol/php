import { test } from "node:test";
import assert from "node:assert/strict";
import { AHEAD, TODAY, check, records } from "./helpers/side-data-env.js";

test("researched rows need a confidence level", () => {
  assert.match(check({ confidence: "" }).errors[0], /confidence is required when data_status is researched/);
  assert.deepEqual(check({ data_status: "curated", confidence: "", last_checked: "" }).errors, []);
  assert.ok(records.filter((r) => r.data_status !== "curated").every((r) => r.confidence), "every researched row has a confidence");
});

test("a pending change needs a description, and a passed date is a warning", () => {
  assert.match(check({ pending_change: "", pending_date: AHEAD }).errors[0], /pending_change is empty/);
  assert.match(check({ pending_change: "x", pending_date: "2027-02-30" }).errors[0], /pending_date must be empty or a real/);
  const passed = check({ pending_change: "New law", pending_date: "2026-01-01" }, { today: TODAY });
  assert.deepEqual(passed.errors, []);
  assert.match(passed.warnings[0], /pending change was due on 2026-01-01/);
  assert.deepEqual(check({ pending_change: "New law", pending_date: AHEAD }, { today: TODAY }).warnings, []);
});

test("a row last checked more than a year ago is flagged for review", () => {
  const old = check({ last_checked: "2025-01-01" }, { today: "2026-06-01" });
  assert.deepEqual(old.errors, []);
  assert.match(old.warnings[0], /due for review/);
  assert.deepEqual(check({ last_checked: "2026-01-01" }, { today: "2026-06-01" }).warnings, []);
});

test("a curated row with no last_checked is a warning, not an error", () => {
  const curated = check({ data_status: "curated", confidence: "", last_checked: "" });
  assert.deepEqual(curated.errors, []);
  assert.match(curated.warnings[0], /curated and has never been checked/);
  assert.deepEqual(check({ data_status: "curated", confidence: "", last_checked: "2026-10-01" }, { today: TODAY }).warnings, []);
});

test("a last_checked in the future is an error (it would hide the row from the review reminder)", () => {
  assert.match(check({ last_checked: "2099-01-01" }).errors[0], /last_checked is in the future/);
  assert.deepEqual(check({ last_checked: "2026-10-17" }, { today: "2026-10-17" }).errors, []);
});

test("a URL with spaces or backslashes is rejected (browsers repair them, a data file should not rely on it)", () => {
  assert.match(check({ linked_resources: "https://example.org/a b.pdf" }).errors.join("\n"), /linked_resources|url/i);
  assert.match(check({ linked_resources: "https://example.org/a\\b.pdf" }).errors.join("\n"), /linked_resources|url/i);
});
