// The master CSV of either module: it parses strictly, and bad data is reported with its line number.
import { test } from "node:test";
import assert from "node:assert/strict";

/**
 * ctx: what is each module's own: real (its dataset.js), env (its tests/helpers/data-env.js), P, its profile;
 * unquotedRow, a row with a comma that is missing its quotes, and authorityField, the column of the authority.
 */
export function defineDataMaster({ real, env, P, unquotedRow, authorityField }) {
  const { COLUMNS, parseMaster, validateRecords } = real;
  const { errors, records, validate } = env;

  test("master CSV parses strictly and validates", () => {
    assert.deepEqual(errors, []);
    assert.ok(records.length >= 50, `expected at least 50 laws, got ${records.length}`);
  });

  test("an unquoted comma is rejected instead of silently shifting columns", () => {
    assert.throws(() => parseMaster(`${COLUMNS.join(",")}\n${unquotedRow}\n`), /Invalid Record Length/);
  });

  test("validation reports bad data with the line number", () => {
    const base = records[0];
    const only = (patch) => validate({ ...base, ...patch });

    assert.match(only({ region: "mars" })[0], /line 2: region must be one of/);
    for (const code of ["usa", "gb"]) assert.match(only({ country_code: code })[0], /country_code must be 2 uppercase letters/);
    for (const url of ["javascript:alert(1)", "ftp://x"]) assert.match(only({ [P.urlField]: url })[0], /http\(s\) URL/);
    assert.match(only({ law_name: " padded " })[0], /leading\/trailing whitespace/);
    assert.match(only({ [authorityField]: "" })[0], new RegExp(`missing required field ${authorityField}`));

    assert.match(validate(base, { ...base })[0], /duplicate/);
    assert.match(validate(base, { ...base, law_name: "Another", country_name: "Elsewhere" })[0], /two names/);
    const region = base.region === "americas" ? "europe" : "americas";
    assert.match(validate(base, { ...base, law_name: "Another", region })[0], /two regions/);
    assert.match(validateRecords([base], ["country_code"]).errors[0], /header must be exactly/);
  });
}
