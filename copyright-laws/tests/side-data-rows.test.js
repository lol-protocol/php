// The test lives in leyes-comunes/tests/side-data-rows.js; this file passes what is the module's own.
import { test } from "node:test";
import assert from "node:assert/strict";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineSideDataRows } from "../../leyes-comunes/tests/side-data-rows.js";

defineSideDataRows({ env, P });

test("a curated row with no last_checked is a warning, not an error", () => {
  const { TODAY, check } = env;
  const curated = check({ data_status: "curated", confidence: "", last_checked: "" });
  assert.deepEqual(curated.errors, []);
  assert.match(curated.warnings[0], /curated and has never been checked/);
  assert.deepEqual(check({ data_status: "curated", confidence: "", last_checked: "2026-10-01" }, { today: TODAY }).warnings, []);
});
