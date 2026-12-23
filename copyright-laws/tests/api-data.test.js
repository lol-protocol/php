// The test lives in leyes-comunes/tests/api-data.js; this file passes what is the module's own.
import assert from "node:assert/strict";
import { env } from "./helpers/api-env.js";
import { P } from "./helpers/profile.js";
import { defineApiData } from "../../leyes-comunes/tests/api-data.js";

defineApiData({
  ...env,
  live: env,
  P,
  tld: "gb",
  twinPath: "../../privacy-laws/countries/us",
  checkLaws(laws) {
    assert.deepEqual(laws.map((law) => law.law_name), ["Copyright, Designs and Patents Act 1988"]);
  },
});
