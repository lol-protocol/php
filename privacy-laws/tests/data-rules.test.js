// The rules both modules share are in leyes-comunes/tests/data-rules.js; here, the ones of this module.
import { test } from "node:test";
import assert from "node:assert/strict";
import * as real from "../scripts/lib/dataset.js";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineDataRules } from "../../leyes-comunes/tests/data-rules.js";

const { check, records } = env;
const only = (patch) => check(patch).errors;

defineDataRules({ real, env, P });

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
  for (const r of records) {
    assert.match(r.last_checked, /^\d{4}-\d{2}-\d{2}$/, r.country_code);
  }
  assert.match(only({ data_status: "curated", confidence: "", last_checked: "" })[0], /last_checked is required/, "curated rows need a date too");
  assert.match(only({ website_url: "" })[0], /missing required field website_url/);
});
