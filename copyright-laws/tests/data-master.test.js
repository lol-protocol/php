// The rules both modules share are in leyes-comunes/tests/data-master.js; here, the ones of this module's columns.
import { test } from "node:test";
import assert from "node:assert/strict";
import * as real from "../scripts/lib/dataset.js";
import { env } from "./helpers/data-env.js";
import { P } from "./helpers/profile.js";
import { defineDataMaster } from "../../leyes-comunes/tests/data-master.js";

const { records, validate } = env;

defineDataMaster({
  real,
  env,
  P,
  unquotedRow: "GB,United Kingdom,europe,Copyright, Designs and Patents Act 1988,Copyright,Life + 70 years,a,b,c,d,e,No,f,Berne,https://x.uk/",
  authorityField: "enforcement_body",
});

test("law names with commas stay aligned (regression: columns used to shift)", () => {
  const byCode = (code) => records.find((r) => r.country_code === code);

  const gb = byCode("GB");
  assert.equal(gb.law_name, "Copyright, Designs and Patents Act 1988");
  assert.equal(gb.protection_type, "Copyright");
  assert.equal(gb.term_of_protection, "Author's life + 70 years");
  assert.match(gb.treaties_signatory, /^Berne\/TRIPS\/WCT/); // more memberships may be appended as they are confirmed
  assert.equal(gb.linked_resources, "https://www.legislation.gov.uk/ukpga/1988/48/contents");

  assert.equal(byCode("CA").law_name, "Copyright Act (R.S.C., 1985)");
  assert.equal(byCode("BR").law_name, "Law No. 9,610/1998");
  assert.equal(byCode("CL").law_name, "Law No. 17,336");
  for (const code of ["CA", "BR", "CL"]) assert.equal(byCode(code).protection_type, "Copyright");
});

test("validation checks this module's own columns", () => {
  const base = records[0];
  const only = (patch) => validate({ ...base, ...patch });

  assert.match(only({ protection_type: "Patent" })[0], /line 2: protection_type must be one of/);
  assert.match(only({ term_of_protection: "Copyright" })[0], /should state a number of years/);
  assert.match(only({ treaties_signatory: "Berne/Hague" })[0], /unknown treaty "Hague"/);
  assert.match(only({ treaties_signatory: "Berne/Berne" })[0], /same treaty twice/);
  assert.match(only({ treaties_not_party: "Hague" })[0], /unknown treaty "Hague" in treaties_not_party/);
  assert.match(only({ treaties_not_party: "WCT/WCT" })[0], /treaties_not_party lists the same treaty twice/);
  assert.match(only({ treaties_signatory: "Berne/TRIPS", treaties_not_party: "TRIPS" })[0], /TRIPS is listed both in treaties_signatory and in treaties_not_party/);
  assert.match(only({ registration_required: "Fair dealing exceptions" })[0], /registration_required must be/);

  assert.deepEqual(only({ treaties_signatory: "" }), []); // a jurisdiction may be party to no treaty
  assert.deepEqual(only({ registration_required: "No (but beneficial)" }), []);
});
