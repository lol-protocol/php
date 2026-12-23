import { test } from "node:test";
import assert from "node:assert/strict";
import { COLUMNS, parseMaster, validateRecords } from "../scripts/lib/dataset.js";
import { env } from "./helpers/data-env.js";

const { errors, records, validate } = env;

test("master CSV parses strictly and validates", () => {
  assert.deepEqual(errors, []);
  assert.ok(records.length >= 50, `expected at least 50 laws, got ${records.length}`);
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

test("an unquoted comma is rejected instead of silently shifting columns", () => {
  const row = "EU,European Union,europe,GDPR,EC,2016-04-27,2018-05-25,a,b,Lawful basis, consent,c,d,e,f,g,https://x.eu/,English,GDPR,,n";
  assert.throws(() => parseMaster(`${COLUMNS.join(",")}\n${row}\n`), /Invalid Record Length/);
});

test("validation reports bad data with the line number", () => {
  const base = records[0];
  const only = (patch) => validate({ ...base, ...patch });

  assert.match(only({ effective_date: "2018-13-40" })[0], /line 2: effective_date must be a real YYYY-MM-DD date/);
  assert.match(only({ enactment_date: "2019-01-01", effective_date: "2018-01-01" })[0], /before enactment_date/);
  assert.match(only({ region: "mars" })[0], /region must be one of/);
  assert.match(only({ country_code: "usa" })[0], /country_code must be 2 uppercase letters/);
  assert.match(only({ language: "https://shifted.example" })[0], /language must look like/);
  assert.match(only({ website_url: "javascript:alert(1)" })[0], /http\(s\) URL/);
  assert.match(only({ frameworks_not: "Schengen" })[0], /unknown framework "Schengen" in frameworks_not/);
  assert.match(only({ frameworks_not: "GDPR/GDPR" })[0], /frameworks_not lists the same framework twice/);
  assert.match(only({ frameworks: "CoE-108", frameworks_not: "CoE-108" })[0], /CoE-108 is listed both in frameworks and in frameworks_not/);
  for (const host of ["http://127.0.0.1:8080/x", "http://localhost/x", "http://169.254.169.254/latest/", "http://10.0.0.5/", "http://192.168.1.1/", "http://172.20.0.1/", "http://[::1]/", "http://intranet.internal/"]) {
    assert.match(only({ website_url: host })[0], /public web/, host);
  }
  assert.deepEqual(only({ website_url: "https://example.org/172.16.0.1" }), []); // only the host counts
  assert.match(only({ law_name: " padded " })[0], /leading\/trailing whitespace/);
  assert.match(only({ enforcement_authority: "" })[0], /missing required field enforcement_authority/);

  assert.match(validate(base, { ...base })[0], /duplicate/);
  assert.match(validate(base, { ...base, law_name: "Another", country_name: "Elsewhere" })[0], /two names/);
  assert.match(validate(base, { ...base, law_name: "Another", region: "americas" })[0], /two regions/);
  assert.match(validateRecords([base], ["country_code"]).errors[0], /header must be exactly/);
});
