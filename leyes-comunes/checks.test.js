// The shared checks of leyes-comunes/js/dataset/ that need no data: public URLs, empty values, the three states of a list.
import { test } from "node:test";
import assert from "node:assert/strict";
import { createCheckMemberships, isNotSpecified, isPrivateHost, isPublicUrl } from "./js/dataset.js";

test("public domains that start like a private IPv6 range are public", () => {
  for (const url of ["https://fda.gov/", "https://fcc.gov/x", "https://fdic.gov/", "https://fe80.example/"]) assert.equal(isPublicUrl(url), true, url);
});

test("local and private hosts are not public, in IPv4, IPv6 and by name", () => {
  const hosts = ["localhost", "localhost.", "a.internal", "10.0.0.1", "192.168.1.1", "[::]", "[::1]", "[fd00::1]", "[fc12:3::1]", "[fe80::1]", "[febf::1]", "[::ffff:127.0.0.1]"];
  for (const host of hosts) assert.equal(isPrivateHost(`http://${host}/`), true, host);
  assert.equal(isPrivateHost("http://[2606:4700::1111]/"), false);
  assert.equal(isPublicUrl("ftp://example.org/"), false);
});

test("empty and \"Not specified\" values, in any case", () => {
  for (const value of ["", " ", null, undefined, "Not specified", "not SPECIFIED "]) assert.equal(isNotSpecified(value), true);
  assert.equal(isNotSpecified("Not specified in the act"), false);
});

test("the three states: unknown, repeated and contradictory values fail, the rest passes", () => {
  const check = createCheckMemberships({ noun: "treaty", known: ["A", "B"], yesField: "yes", noField: "no" });
  const errors = (record) => {
    const out = [];
    check(record, (message) => out.push(message));
    return out;
  };
  assert.deepEqual(errors({ yes: "A", no: "B" }), []);
  assert.deepEqual(errors({ yes: "", no: "" }), []);
  assert.deepEqual(errors({ yes: "Z", no: "" }), ['unknown treaty "Z" in yes (allowed: A, B)']);
  assert.deepEqual(errors({ yes: "", no: "B/B" }), ["no lists the same treaty twice: B/B"]);
  assert.deepEqual(errors({ yes: "A/B", no: "B" }), ["B is listed both in yes and in no"]);
});
