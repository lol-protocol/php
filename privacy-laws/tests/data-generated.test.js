// The test lives in leyes-comunes/tests/data-generated.js; this file passes what is the module's own.
import { test } from "node:test";
import assert from "node:assert/strict";
import * as real from "../scripts/lib/dataset.js";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineDataGenerated } from "../../leyes-comunes/tests/data-generated.js";

defineDataGenerated({ real, env, P, module: "privacy-laws" });

test("every country belongs to a known region", () => {
  for (const record of env.records) assert.ok(real.REGIONS.includes(record.region), `${record.country_code}: ${record.region}`);
});
