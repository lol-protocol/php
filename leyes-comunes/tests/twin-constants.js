// The web app cannot import from leyes-comunes/, so a few values live twice: once in the app and once in the build
// scripts. This test makes them fail together instead of drifting apart.
import { test } from "node:test";
import assert from "node:assert/strict";

/** ctx: what is each module's own (app: its app/lib/domain.js + app/lib/util.js; real: its scripts/lib/dataset.js). */
export function defineTwinConstants({ app, real }) {
  test("the app and the build scripts agree on when a row is due for review", () => {
    assert.equal(app.STALE_AFTER_DAYS, real.STALE_AFTER_DAYS);
    assert.equal(app.isReviewDue("2020-01-01", "2020-01-01"), false);
    assert.equal(app.isReviewDue("2020-01-01", "2021-01-01"), true); // 366 days
  });

  test("the app and the build scripts defuse the same spreadsheet formulas", () => {
    const cells = ["=1+1", "+1", "-1", "@SUM(A1)", "\tx", "\rx", "plain", "a=b", ""];
    const quoted = (columns, toCsv) => toCsv(columns, cells.map((c) => ({ v: c }))).trim().split("\n").slice(1);
    assert.deepEqual(quoted(["v"], app.toCsv), quoted(["v"], real.toCsv));
  });
}
