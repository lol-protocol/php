// Rules of the master CSV that are the same in both modules, whatever their columns.
import { test } from "node:test";
import assert from "node:assert/strict";

/** ctx: what is each module's own: real (its dataset.js), env (its tests/helpers/data-env.js) and P, its profile. */
export function defineDataRules({ real, env, P }) {
  const { COLUMNS, TRANSLATED_FIELDS, validateRecords } = real;
  const { base: researched, records } = env;
  const errorsOf = (patch) => validateRecords([{ ...researched, ...patch }], COLUMNS).errors;

  test("the status, the confidence and the date of a row take only the values allowed", () => {
    const statuses = new Set(records.map((r) => r.data_status));
    assert.ok(statuses.has("curated") && statuses.has("researched"));
    assert.match(errorsOf({ data_status: "guessed" })[0], /data_status must be one of/);
    assert.match(errorsOf({ confidence: "certain" })[0], /confidence must be empty or one of/);
    assert.match(errorsOf({ last_checked: "2026-02-30" })[0], /last_checked must be a real/);
    assert.match(errorsOf({ last_checked: "" })[0], /last_checked is required/);
  });

  test("a reference URL is on the public web", () => {
    assert.ok(records.every((r) => r[P.urlField]), "every row has a source");
    for (const host of ["http://127.0.0.1:8080/x", "http://localhost/x", "http://169.254.169.254/latest/", "http://10.0.0.5/", "http://192.168.1.1/", "http://172.20.0.1/", "http://250.1.2.3/", "http://[::1]/", "http://intranet.internal/"]) {
      assert.match(errorsOf({ [P.urlField]: host })[0], /public web/, host);
    }
    assert.deepEqual(errorsOf({ [P.urlField]: "https://example.org/172.16.0.1" }), []); // only the host counts
  });

  test("a row with confidence high and an unconfirmed field is a warning, not an error", () => {
    const base = records.find((r) => r.data_status === "researched" && r.confidence !== "high" && TRANSLATED_FIELDS.every((f) => !real.isUnconfirmed(r[f])));
    const field = TRANSLATED_FIELDS.find((f) => base[f]);
    const row = { ...base, confidence: "high", [field]: `${base[field]} (unconfirmed)` };
    const { errors, warnings } = validateRecords([row], COLUMNS);
    assert.deepEqual(errors.filter((e) => /confidence/.test(e)), []);
    assert.ok(warnings.some((w) => w.includes("confidence high") && w.includes(field)), warnings.join("\n"));
    assert.ok(!validateRecords([{ ...row, confidence: "medium" }], COLUMNS).warnings.some((w) => w.includes("confidence high")));
  });
}
