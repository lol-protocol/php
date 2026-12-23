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
  for (const r of records.filter((x) => x.data_status !== "curated")) {
    assert.match(r.last_checked, /^\d{4}-\d{2}-\d{2}$/, r.country_code);
  }
  assert.deepEqual(only({ data_status: "curated", confidence: "", last_checked: "" }), [], "a curated row may lack a date (it only warns)");
  assert.match(only({ linked_resources: "" })[0], /linked_resources is required/);
});
