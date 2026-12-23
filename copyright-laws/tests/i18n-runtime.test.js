// The test lives in leyes-comunes/tests/i18n-runtime.js; this file passes what is the module's own.
import { test } from "node:test";
import assert from "node:assert/strict";
import { env } from "./helpers/i18n-env.js";
import { defineI18nRuntime } from "../../leyes-comunes/tests/i18n-runtime.js";

defineI18nRuntime({ env, countryLabel: "Jurisdiction" });

test("the plurals of \"jurisdiction\" follow each language's rules too", () => {
  const { plural, setLanguage } = env;
  const forms = (code) => {
    setLanguage(code, { persist: false });
    return [0, 1, 2].map((n) => plural("unit.jurisdiction", n));
  };
  assert.deepEqual(forms("eng"), ["0 jurisdictions", "1 jurisdiction", "2 jurisdictions"]);
  assert.deepEqual(forms("fra"), ["0 juridiction", "1 juridiction", "2 juridictions"]);
  assert.deepEqual(forms("deu"), ["0 Rechtsordnungen", "1 Rechtsordnung", "2 Rechtsordnungen"]);
  setLanguage("eng", { persist: false });
});
