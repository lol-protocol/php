import { test } from "node:test";
import assert from "node:assert/strict";

export function defineFiltersRealTests({ chart, env, bundle, bundleKey }) {
  const { rows } = env.data;

  test("hydrate flattens the bundle into one row per law, each with its own id", () => {
    assert.equal(rows.length, bundle[bundleKey].reduce((n, c) => n + c.laws.length, 0));
    assert.equal(new Set(rows.map((r) => r.id)).size, rows.length);
  });

  test("niceScale picks round tick steps", () => {
    for (const [value, max, step] of [[0, 1, 1], [1, 1, 1], [16, 20, 5], [17, 20, 5], [30, 30, 10]]) {
      assert.deepEqual(chart.niceScale(value), { max, step }, String(value));
    }
  });
}
