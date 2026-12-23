// apply-research: findings of a research file become rows and cells, each with its source, or nothing at all. (part 2)
import { test } from "node:test";
import assert from "node:assert/strict";
import * as real from "../scripts/lib/dataset.js";
import { groupFacts } from "../../leyes-comunes/js/apply-research.js";
import { sandbox, facts, NEW } from "./helpers/apply-research-env.js";

test("facts below --min and UNKNOWN values are ignored; the strongest fact for a field wins", () => {
  const grouped = groupFacts(
    [
      { code: "ZZ", field: "penalties_range", value: "UNKNOWN", conf: "low", source: "" },
      { code: "ZZ", field: "retention_period", value: "weak", conf: "low", source: "https://a.example/x" },
      { code: "ZZ", field: "retention_period", value: "strong", conf: "high", source: "https://b.example/y" },
      { code: "ZZ", field: "exemptions", value: "weak only", conf: "low", source: "" },
    ],
    { min: "medium" },
  );
  assert.deepEqual([...grouped.get("ZZ").facts.keys()], ["retention_period"]);
  assert.equal(grouped.get("ZZ").facts.get("retention_period").value, "strong");
});

test("a mistyped --min is an error, not a run that accepts every confidence", () => {
  assert.throws(() => groupFacts([], { min: "hihg" }), /min must be one of high\|medium\|low/);
});

test("a bad new row is skipped, and a patch that would break validation writes nothing", () => {
  const { master, run } = sandbox();
  const before = real.loadMaster(master).records.length;
  const skipped = run.applyResearch({ research: facts("ZZ", NEW), batch: { ZZ: { name: "Zedland", region: "nowhere" } } });
  assert.match(skipped.skipped[0].why, /region must be one of/);
  const law = real.loadMaster(master).records[0];
  assert.throws(
    () => run.applyResearch({ research: facts(law.country_code, [["enactment_date", "not a date", "high"]]) }),
    /would not validate, nothing was written/,
  );
  assert.equal(real.loadMaster(master).records.length, before);
  assert.equal(real.loadMaster(master).records[0].enactment_date, law.enactment_date);
});
