// apply-research: findings of a research file become rows and cells, each with its source, or nothing at all.
import { test } from "node:test";
import assert from "node:assert/strict";
import * as real from "../scripts/lib/dataset.js";
import { sandbox, TODAY, facts, NEW } from "./helpers/apply-research-env.js";

test("a country with no law becomes a researched row with a source per fact and the weakest confidence", () => {
  const { dataset, master, run } = sandbox();
  const report = run.applyResearch({ research: facts("ZZ", NEW), batch: { ZZ: { name: "Zedland", region: "europe" } }, today: TODAY });
  assert.equal(report.added.length, 1);
  const { records } = real.loadMaster(master);
  const row = records.find((r) => r.country_code === "ZZ");
  assert.equal(row.country_name, "Zedland");
  assert.equal(row.data_status, "researched");
  assert.equal(row.confidence, "low");
  assert.equal(row.last_checked, TODAY);
  assert.equal(row.term_of_protection, "Author's life + 50 years");
  // The mark goes on descriptive values only; a name keeps its plain text and its source says "low".
  assert.equal(row.author_rights, "Economic rights (unconfirmed)");
  assert.equal(row.enforcement_body, "Copyright Office (unknown acronym)");
  const sources = real.loadSources(master).rows.filter((s) => s.country_code === "ZZ");
  assert.equal(sources.length, NEW.length);
  assert.equal(sources.find((s) => s.field === "enforcement_body").confidence, "low");
  assert.deepEqual(real.validateSources(real.loadSources(master).rows, records), []);
});

test("a new country without a required column is skipped, and NOLAW rows are only reported", () => {
  const { master, run } = sandbox();
  const before = real.loadMaster(master).records.length;
  const report = run.applyResearch({
    research: [...facts("ZZ", NEW.slice(0, 3)), { code: "QQ", field: "status", value: "NOLAW: no copyright act found", conf: "low", source: "" }],
    batch: { ZZ: { name: "Zedland", region: "europe" } },
  });
  assert.match(report.skipped[0].why, /enforcement_body/);
  // Complete as to required columns but not as to format: the project's validation says why.
  const odd = run.applyResearch({ research: facts("ZY", [...NEW.filter(([f]) => f !== "registration_required"), ["registration_required", "maybe", "medium"]]), batch: { ZY: { name: "Zyland", region: "europe" } } });
  assert.match(odd.skipped[0].why, /registration_required must be/);
  assert.deepEqual(report.nolaw, [{ code: "QQ", reason: "no copyright act found" }]);
  assert.equal(real.loadMaster(master).records.length, before);
});

test("an existing law gets only the cells that differ, with the unconfirmed mark for weak facts", () => {
  const { master, run } = sandbox();
  const law = real.loadMaster(master).records.find((r) => r.orphan_works);
  const same = [["orphan_works", law.orphan_works.replace(/\s*\(unconfirmed\)$/, ""), "high"]];
  const confirmed = run.applyResearch({ research: facts(law.country_code, same), today: TODAY });
  // Emptied first: a weak fact fills a gap, but does not replace a firm value (leyes-comunes/tests/verify.js).
  real.writeCsv(master, real.COLUMNS, real.loadMaster(master).records.map((r) => (r.country_code === law.country_code ? { ...r, moral_rights: "" } : r)));
  const changed = run.applyResearch({ research: facts(law.country_code, [["moral_rights", "Attribution and integrity (art. 9)", "low"]]), today: TODAY });
  assert.ok(confirmed.patched.length <= 1);
  assert.deepEqual(changed.patched[0].fields, ["moral_rights"]);
  assert.equal(real.loadMaster(master).records.find((r) => r.country_code === law.country_code && r.law_name === law.law_name).moral_rights, "Attribution and integrity (art. 9) (unconfirmed)");
});
