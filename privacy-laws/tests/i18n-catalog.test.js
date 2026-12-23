// The test lives in leyes-comunes/tests/i18n-catalog.js; this file passes what is the module's own.
import { test } from "node:test";
import assert from "node:assert/strict";
import * as real from "../scripts/lib/dataset.js";
import * as app from "../app/lib/domain.js";
import { env } from "./helpers/i18n-env.js";
import { defineI18nCatalog } from "../../leyes-comunes/tests/i18n-catalog.js";

defineI18nCatalog({ env, real, app, ownKeys: real.FRAMEWORKS.map((framework) => `framework.${framework}`) });

test("the framework vocabulary is the same in the dataset validation and in the app", () => {
  assert.deepEqual(app.FRAMEWORK_ORDER, real.FRAMEWORKS);
});
