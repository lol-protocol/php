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
  unquotedRow: "EU,European Union,europe,GDPR,EC,2016-04-27,2018-05-25,a,b,Lawful basis, consent,c,d,e,f,g,https://x.eu/,English,GDPR,,n",
  authorityField: "enforcement_authority",
});

test("rows with commas inside fields stay aligned (regression: columns used to shift)", () => {
  const find = (code, text) => records.find((r) => r.country_code === code && r.law_name.includes(text));

  const gdpr = find("EU", "GDPR");
  assert.equal(gdpr.key_requirements, "Lawful basis, consent, data subject rights");
  assert.equal(gdpr.enforcement_authority, "European Data Protection Board & National DPAs");
  assert.equal(gdpr.website_url, "https://gdpr-info.eu/");

  assert.match(find("US", "CCPA").penalties_range, /^USD 2,663 per violation; USD 7,988 /);
  assert.equal(find("US", "COPPA").penalties_range, "Up to $53,088 per violation (inflation-adjusted FTC maximum, 2025 amount, unchanged for 2026) (unconfirmed)");
  assert.equal(find("CA", "PIPEDA").penalties_range, "Up to $100,000 CAD");
  assert.equal(find("IN", "Digital Personal").penalties_range, "Up to ₹250 Cr penalty");
});

test("validation checks this module's own columns", () => {
  const base = records[0];
  const only = (patch) => validate({ ...base, ...patch });

  assert.match(only({ effective_date: "2018-13-40" })[0], /line 2: effective_date must be a real YYYY-MM-DD date/);
  assert.match(only({ enactment_date: "2019-01-01", effective_date: "2018-01-01" })[0], /before enactment_date/);
  assert.match(only({ language: "https://shifted.example" })[0], /language must look like/);
  assert.match(only({ frameworks_not: "Schengen" })[0], /unknown framework "Schengen" in frameworks_not/);
  assert.match(only({ frameworks_not: "GDPR/GDPR" })[0], /frameworks_not lists the same framework twice/);
  assert.match(only({ frameworks: "CoE-108", frameworks_not: "CoE-108" })[0], /CoE-108 is listed both in frameworks and in frameworks_not/);
});
