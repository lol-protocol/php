// createCheckMemberships (leyes-comunes/js/dataset/check-memberships.js): the three states of treaties and frameworks.
import { test } from "node:test";
import assert from "node:assert/strict";
import { createCheckMemberships } from "./js/dataset.js";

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
