import { test } from "node:test";
import assert from "node:assert/strict";
import { COLUMNS, TRANSLATED_FIELDS, validateRecords } from "../scripts/lib/dataset.js";
import { env } from "./helpers/data-env.js";

const { records } = env;

test("framework data has three states and adequacy is never 'no' for EU/EEA states", () => {
  const row = (code) => records.find((r) => r.country_code === code);
  assert.equal(row("DE").frameworks_not, "");
  assert.ok(row("US").frameworks_not.split("/").includes("GDPR"));
  for (const r of records.filter((x) => x.frameworks.split("/").includes("GDPR"))) {
    assert.ok(!r.frameworks_not.includes("EU-Adequacy"), `${r.country_code}: adequacy does not apply inside the EU/EEA`);
  }
  // The CBPR roster could not be fully retrieved, so nobody is recorded as outside it.
  assert.ok(records.every((r) => !r.frameworks_not.includes("APEC-CBPR")));
});

test("every row says where its data comes from", () => {
  const statuses = new Set(records.map((r) => r.data_status));
  assert.ok(statuses.has("curated") && statuses.has("researched"));
  for (const r of records) {
    assert.match(r.last_checked, /^\d{4}-\d{2}-\d{2}$/, r.country_code);
    assert.ok(r.website_url, `${r.country_code} has a source`);
  }
  const base = records.find((r) => r.data_status === "researched");
  const only = (patch) => validateRecords([{ ...base, ...patch }], COLUMNS).errors;
  assert.match(only({ data_status: "guessed" })[0], /data_status must be one of/);
  assert.match(only({ confidence: "certain" })[0], /confidence must be empty or one of/);
  assert.match(only({ last_checked: "2026-02-30" })[0], /last_checked must be a real/);
  assert.match(only({ last_checked: "" })[0], /last_checked is required/);
  assert.match(only({ data_status: "curated", confidence: "", last_checked: "" })[0], /last_checked is required/, "curated rows need a date too");
  assert.match(only({ website_url: "" })[0], /missing required field website_url/);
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
