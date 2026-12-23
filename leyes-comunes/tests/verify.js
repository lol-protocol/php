// verify: the repeatable part of checking "(unconfirmed)" values against the text of their sources.
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { isUnconfirmed } from "../js/dataset.js";

/** ctx: what is each module's own (parse, real, sandbox, MARK, csv). */
export function defineVerify({ parse, real, sandbox, MARK, csv }) {
  test("plan lists the countries with unconfirmed values, most first, and honours only, skip and limit", () => {
    const { verify } = sandbox();
    const all = verify.plan({});
    assert.ok(all.length > 5);
    assert.ok(all.every((c) => c.values.length && c.values.every((v) => v.law && v.field && !MARK.test(v.current))));
    assert.deepEqual(all.map((c) => c.values.length), [...all.map((c) => c.values.length)].sort((a, b) => b - a), "most values first");
    assert.deepEqual(verify.plan({ only: [all[0].code] }).map((c) => c.code), [all[0].code]);
    assert.ok(!verify.plan({ skip: [all[0].code] }).some((c) => c.code === all[0].code));
    assert.equal(verify.plan({ limit: 3 }).length, 3);
  });

  test("verify plan writes a task file per country, the prompt and the list for the workflow", () => {
    const { work, verify } = sandbox();
    const log = [];
    const original = console.log;
    console.log = (...a) => log.push(a.join(" "));
    try {
      assert.equal(verify.main(["plan", `--out=${work}`, "--limit=2"]), 0);
    } finally {
      console.log = original;
    }
    const [first] = verify.plan({ limit: 2 });
    const task = JSON.parse(readFileSync(join(work, "tasks", `${first.code}.json`), "utf-8"));
    assert.equal(task.country, first.code.toUpperCase());
    assert.deepEqual(task.unconfirmed, first.values);
    assert.match(readFileSync(join(work, "PROMPT.md"), "utf-8"), /Never invent/);
    assert.match(log.join("\n"), new RegExp(`${first.code},`));
  });

  test("apply patches the value a text supports, drops its mark and records its source; low confidence is ignored", () => {
    const { master, work, verify } = sandbox();
    const { records } = real.loadMaster(master);
    const law = records.find((r) => real.TRANSLATED_FIELDS.some((f) => MARK.test(r[f])) && records.filter((x) => x.country_code === r.country_code).length === 1);
    const field = real.TRANSLATED_FIELDS.find((f) => MARK.test(law[f]));
    const code = law.country_code;
    writeFileSync(join(work, "out", `${code}.csv`), csv([[code, field, "A value the page supports (art. 9)", "low", "https://example.org/weak"]]));
    const ignored = verify.apply({ dir: work });
    assert.deepEqual(ignored.patched, [], "low is below the default minimum");
    assert.match(real.loadMaster(master).records.find((r) => r.country_code === code)[field], MARK);

    writeFileSync(join(work, "out", `${code}.csv`), csv([[code, field, "A value the page supports (art. 9)", "medium", "https://example.org/supports"]]));
    const done = verify.apply({ dir: work, today: real.todayIso() });
    assert.equal(done.patched.length, 1);
    const after = real.loadMaster(master).records.find((r) => r.country_code === code);
    assert.equal(after[field], "A value the page supports (art. 9)");
    const source = real.loadSources(master).rows.find((s) => s.country_code === code && s.field === field);
    assert.equal(source.url, "https://example.org/supports");
    assert.equal(source.confidence, "medium");
    assert.ok(!verify.plan({ only: [code.toLowerCase()] }).some((c) => c.values.some((v) => v.field === field)), "it no longer shows in the plan");
  });

  // A country with one law, and a confirmed descriptive value of it (only those can carry the mark).
  const confirmedValue = (records) => {
    const firm = (r) => real.TRANSLATED_FIELDS.find((f) => r[f] && r[f].trim() === r[f].replace(/\s+/g, " ") && !isUnconfirmed(r[f]));
    const law = records.find((r) => r.last_checked && firm(r) && records.filter((x) => x.country_code === r.country_code).length === 1);
    return { code: law.country_code, field: firm(law), value: law[firm(law)] };
  };

  test("a text that confirms a value as it is gets recorded: its source and the date", () => {
    const { master, work, verify } = sandbox();
    const { code, field, value } = confirmedValue(real.loadMaster(master).records);
    const url = "https://example.org/confirms";
    writeFileSync(join(work, "out", `${code}.csv`), csv([[code, field, value, "high", url]]));
    assert.deepEqual(verify.apply({ dir: work }).patched.map((p) => p.fields), [[field]]);
    assert.equal(real.loadMaster(master).records.find((r) => r.country_code === code)[field], value);
    assert.equal(real.loadSources(master).rows.find((s) => s.country_code === code && s.field === field).url, url);
    assert.deepEqual(verify.apply({ dir: work }).patched, [], "the second time there is nothing new");
  });

  test("a weak source that disagrees with a confirmed value is only reported; a doubtful value is still replaced", () => {
    const { master, work, verify } = sandbox();
    const { records } = real.loadMaster(master);
    const { code, field, value } = confirmedValue(records);
    writeFileSync(join(work, "out", `${code}.csv`), csv([[code, field, "Another term, 99 years", "low", "https://example.org/weak"]]));
    const report = verify.apply({ dir: work, min: "low" });
    assert.deepEqual(report.patched, []);
    assert.deepEqual(report.kept.map(({ code: c, field: f, current, proposed }) => [c, f, current, proposed]), [[code, field, value, "Another term, 99 years"]]);
    const saved = () => real.loadMaster(master).records.find((r) => r.country_code === code)[field];
    assert.equal(saved(), value);
    real.writeCsv(master, real.COLUMNS, records.map((r) => (r.country_code === code ? { ...r, [field]: `${value} (unconfirmed)` } : r)));
    assert.equal(verify.apply({ dir: work, min: "low" }).patched.length, 1);
    assert.equal(saved(), "Another term, 99 years (unconfirmed)");
  });

  test("a weak source that agrees with a confirmed value does not mark it (unconfirmed)", () => {
    const { master, work, verify } = sandbox();
    const { code, field, value } = confirmedValue(real.loadMaster(master).records);
    writeFileSync(join(work, "out", `${code}.csv`), csv([[code, field, value, "low", "https://example.org/weak"]]));
    verify.apply({ dir: work, min: "low" });
    assert.equal(real.loadMaster(master).records.find((r) => r.country_code === code)[field], value);
  });
}
