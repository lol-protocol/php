// The test lives in leyes-comunes/tests/data-generated.js; this file passes what is the module's own.
import { test } from "node:test";
import assert from "node:assert/strict";
import * as real from "../scripts/lib/dataset.js";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineDataGenerated } from "../../leyes-comunes/tests/data-generated.js";

defineDataGenerated({ real, env, P, module: "copyright-laws" });

test("regions, protection types and treaties come from the allowed lists", () => {
  const { PROTECTION_TYPES, REGIONS, TREATIES } = real;
  for (const record of env.records) {
    assert.ok(REGIONS.includes(record.region), `${record.country_code}: ${record.region}`);
    assert.ok(PROTECTION_TYPES.includes(record.protection_type), `${record.country_code}: ${record.protection_type}`);
    for (const treaty of record.treaties_signatory.split("/").filter(Boolean)) assert.ok(TREATIES.includes(treaty), treaty);
  }
});
