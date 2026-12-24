// isUnconfirmed / stripUnconfirmed (leyes-comunes/js/dataset/checks.js): the "(unconfirmed)" mark, read in one way everywhere.
import { test } from "node:test";
import assert from "node:assert/strict";
import { isUnconfirmed, stripUnconfirmed } from "./js/dataset.js";

test("the mark counts only at the end, in any case, with trailing spaces", () => {
  assert.equal(isUnconfirmed("10 years (unconfirmed)"), true);
  assert.equal(isUnconfirmed("10 years (Unconfirmed)  "), true);
  assert.equal(isUnconfirmed("No (none found; unconfirmed)"), true);
  assert.equal(isUnconfirmed("(unconfirmed) 10 years"), false);
  assert.equal(isUnconfirmed(undefined), false);
});

test("stripUnconfirmed drops the mark and the space before it", () => {
  assert.equal(stripUnconfirmed("10 years (unconfirmed)"), "10 years");
  assert.equal(stripUnconfirmed("No (none found; unconfirmed)"), "No (none found)");
  assert.equal(stripUnconfirmed("10 years"), "10 years");
  assert.equal(stripUnconfirmed(null), "");
});
