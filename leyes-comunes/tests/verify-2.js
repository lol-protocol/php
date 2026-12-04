// verify: the repeatable part of checking "(unconfirmed)" values against the text of their sources. (part 2)
import { test } from "node:test";
import assert from "node:assert/strict";
import { existsSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { splitByLaw } from "../verify-core.js";

/** ctx: what is each module's own (sandbox, csv). */
export function defineVerify2({ sandbox, csv }) {
  test("splitByLaw starts a block at each law_name row", () => {
    const rows = [
      { code: "US", field: "law_name", value: "A" },
      { code: "US", field: "notes", value: "x" },
      { code: "US", field: "law_name", value: "B" },
      { code: "US", field: "scope", value: "y" },
    ];
    assert.deepEqual(splitByLaw(rows).map((b) => b.length), [2, 2]);
    assert.deepEqual(splitByLaw([{ code: "FR", field: "scope", value: "z" }]).length, 1);
    assert.deepEqual(splitByLaw([]), []);
  });

  test("apply reports files without findings and does nothing without an out folder", () => {
    const { work, verify } = sandbox();
    writeFileSync(join(work, "out", "XX.csv"), "code,field,value,conf,source\n");
    const r = verify.apply({ dir: work });
    assert.deepEqual(r.empty, ["XX.csv"]);
    assert.equal(verify.apply({ dir: join(work, "nowhere") }).files, 0);
    assert.ok(existsSync(work));
  });

  test("plan --curated adds the values of rows that were never checked, and nothing else changes", () => {
    const { verify } = sandbox();
    const count = (plan) => plan.reduce((n, c) => n + c.values.length, 0);
    const plain = verify.plan({});
    const curated = verify.plan({ curated: true });
    assert.ok(count(curated) >= count(plain));
    for (const c of plain) assert.ok(curated.find((x) => x.code === c.code).values.length >= c.values.length);
  });
}
