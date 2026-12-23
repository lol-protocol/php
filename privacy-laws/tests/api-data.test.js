// The test lives in leyes-comunes/tests/api-data.js; this file passes what is the module's own.
import assert from "node:assert/strict";
import { env } from "./helpers/api-env.js";
import { P } from "./helpers/profile.js";
import { defineApiData } from "../../leyes-comunes/tests/api-data.js";

defineApiData({
  ...env,
  live: env,
  P,
  tld: "us",
  twinPath: "../../copyright-laws/jurisdictions/gb",
  checkLaws(laws) {
    assert.ok(laws.length >= 2 && laws.every((law) => law.country_code === "US"));
    assert.equal(laws.find((law) => law.law_name.includes("COPPA")).penalties_range, "Up to $53,088 per violation (inflation-adjusted FTC maximum, 2025 amount, unchanged for 2026) (unconfirmed)");
  },
});
