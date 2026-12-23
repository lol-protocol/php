// apply-research: findings of a research file become rows and cells, each with its source, or nothing at all.
import { test } from "node:test";
import assert from "node:assert/strict";
import { groupFacts } from "../js/apply-research.js";

/**
 * ctx: what is each module's own: env (its tests/helpers/apply-research-env.js), real (its dataset.js) and P. `env.NEW` is
 * a complete new law; `env.samples`, the { field, value } the tests look at: `plain` (firm), `weak` (low confidence,
 * descriptive), `weakName` (low confidence, a name) and `invalid` (a value the validation refuses).
 */
export function defineApplyResearch({ env, real, P }) {
  const { NEW, TODAY, facts, sandbox } = env;
  const { plain, weak, weakName, invalid } = env.samples;

  test("a country with no law becomes a researched row with a source per fact and the weakest confidence", () => {
    const { master, run } = sandbox();
    const report = run.applyResearch({ research: facts("ZZ", NEW), batch: { ZZ: { name: "Zedland", region: "europe" } }, today: TODAY });
    assert.equal(report.added.length, 1);
    const { records } = real.loadMaster(master);
    const row = records.find((r) => r.country_code === "ZZ");
    assert.equal(row.country_name, "Zedland");
    assert.equal(row.data_status, "researched");
    assert.equal(row.confidence, "low");
    assert.equal(row.last_checked, TODAY);
    assert.equal(row[plain.field], plain.value);
    // The mark goes on descriptive values only; a name keeps its plain text and its source says "low".
    assert.equal(row[weak.field], `${weak.value} (unconfirmed)`);
    assert.equal(row[weakName.field], weakName.value);
    const sources = real.loadSources(master).rows.filter((s) => s.country_code === "ZZ");
    assert.equal(sources.length, NEW.length);
    assert.equal(sources.find((s) => s.field === weakName.field).confidence, "low");
    assert.deepEqual(real.validateSources(real.loadSources(master).rows, records), []);
  });

  test("a new country without a required column is skipped, and NOLAW rows are only reported", () => {
    const { master, run } = sandbox();
    const before = real.loadMaster(master).records.length;
    const report = run.applyResearch({
      research: [...facts("ZZ", NEW.slice(0, 3)), { code: "QQ", field: "status", value: "NOLAW: no copyright act found", conf: "low", source: "" }],
      batch: { ZZ: { name: "Zedland", region: "europe" } },
    });
    assert.match(report.skipped[0].why, /^missing /);
    // Complete as to required columns but not as to format: the project's validation says why.
    const odd = run.applyResearch({ research: facts("ZY", [...NEW.filter(([f]) => f !== invalid.field), [invalid.field, invalid.value, "medium"]]), batch: { ZY: { name: "Zyland", region: "europe" } } });
    assert.match(odd.skipped[0].why, new RegExp(`${invalid.field} must be`));
    assert.deepEqual(report.nolaw, [{ code: "QQ", reason: "no copyright act found" }]);
    assert.equal(real.loadMaster(master).records.length, before);
  });

  test("an existing law gets only the cells that differ, with the unconfirmed mark for weak facts", () => {
    const { master, run } = sandbox();
    const law = real.loadMaster(master).records.find((r) => r[P.freeField]);
    const same = [[P.freeField, law[P.freeField].replace(/\s*\(unconfirmed\)$/, ""), "high"]];
    const confirmed = run.applyResearch({ research: facts(law.country_code, same), today: TODAY });
    // Emptied first: a weak fact fills a gap, but does not replace a firm value (see verify.js).
    real.writeCsv(master, real.COLUMNS, real.loadMaster(master).records.map((r) => (r.country_code === law.country_code ? { ...r, [weak.field]: "" } : r)));
    const changed = run.applyResearch({ research: facts(law.country_code, [[weak.field, weak.value, "low"]]), today: TODAY });
    assert.ok(confirmed.patched.length <= 1);
    assert.deepEqual(changed.patched[0].fields, [weak.field]);
    assert.equal(real.loadMaster(master).records.find((r) => r.country_code === law.country_code && r.law_name === law.law_name)[weak.field], `${weak.value} (unconfirmed)`);
  });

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

  test("a bad new row is skipped, and a patch that would break validation writes nothing", () => {
    const { master, run } = sandbox();
    const before = real.loadMaster(master).records.length;
    const skipped = run.applyResearch({ research: facts("ZZ", NEW), batch: { ZZ: { name: "Zedland", region: "nowhere" } } });
    assert.match(skipped.skipped[0].why, /region must be one of/);
    const law = real.loadMaster(master).records[0];
    assert.throws(
      () => run.applyResearch({ research: facts(law.country_code, [[invalid.field, invalid.value, "high"]]) }),
      /would not validate, nothing was written/,
    );
    assert.equal(real.loadMaster(master).records.length, before);
    assert.equal(real.loadMaster(master).records[0][invalid.field], law[invalid.field]);
  });
}
