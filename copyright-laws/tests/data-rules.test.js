import { test } from "node:test";
import assert from "node:assert/strict";
import { join } from "node:path";
import { COLUMNS, TRANSLATED_FIELDS, validateRecords } from "../scripts/lib/dataset.js";
import { errors, records } from "./helpers/data-env.js";

test("treaty data has three states and the known non-members are recorded", () => {
  const row = (code) => records.find((r) => r.country_code === code);
  // The EU is party to TRIPS, the WCT and the WPPT, but not to Berne (its Member States are).
  assert.ok(!row("EU").treaties_signatory.split("/").includes("Berne"));
  assert.ok(row("EU").treaties_not_party.split("/").includes("Berne"));
  assert.match(row("EU").notes, /not a party to the Berne Convention/);
  // Taiwan is a WTO member but cannot join Berne.
  assert.equal(row("TW").treaties_signatory, "TRIPS");
  assert.ok(row("TW").treaties_not_party.includes("Berne"));
  // Disputed terms keep the plain value; the caveat moved to notes.
  assert.equal(row("IR").term_of_protection, "Author's life + 50 years");
  assert.match(row("IR").notes, /life \+ 30/);
});

test("every row says where its data comes from", () => {
  const statuses = new Set(records.map((r) => r.data_status));
  assert.ok(statuses.has("curated") && statuses.has("researched"));
  for (const r of records.filter((x) => x.data_status !== "curated")) {
    assert.match(r.last_checked, /^\d{4}-\d{2}-\d{2}$/, r.country_code);
  }
  const base = records.find((r) => r.data_status === "researched");
  const only = (patch) => validateRecords([{ ...base, ...patch }], COLUMNS).errors;
  assert.match(only({ data_status: "guessed" })[0], /data_status must be one of/);
  assert.match(only({ confidence: "certain" })[0], /confidence must be empty or one of/);
  assert.match(only({ last_checked: "2026-02-30" })[0], /last_checked must be a real/);
  assert.match(only({ last_checked: "" })[0], /last_checked is required/);
  assert.deepEqual(only({ data_status: "curated", confidence: "", last_checked: "" }), [], "a curated row may lack a date (it only warns)");
  assert.match(only({ linked_resources: "" })[0], /linked_resources is required/);
  assert.ok(records.every((r) => r.linked_resources), "every row has a source");
});

test("a row with confidence high and an unconfirmed field is a warning, not an error", () => {
  const base = records.find((r) => r.data_status === "researched" && r.confidence !== "high" && TRANSLATED_FIELDS.every((f) => !/\(unconfirmed\)\s*$/.test(r[f] ?? "")));
  const field = TRANSLATED_FIELDS.find((f) => base[f]);
  const row = { ...base, confidence: "high", [field]: `${base[field]} (unconfirmed)` };
  const { errors, warnings } = validateRecords([row], COLUMNS);
  assert.deepEqual(errors.filter((e) => /confidence/.test(e)), []);
  assert.ok(warnings.some((w) => w.includes("confidence high") && w.includes(field)), warnings.join("\n"));
  assert.ok(!validateRecords([{ ...row, confidence: "medium" }], COLUMNS).warnings.some((w) => w.includes("confidence high")));
});
