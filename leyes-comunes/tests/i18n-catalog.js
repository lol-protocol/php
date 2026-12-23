// The catalogue of texts: every language complete, placeholders and plurals consistent, no key missing or unused.
import { test } from "node:test";
import assert from "node:assert/strict";

/**
 * ctx: what is each module's own: env (its tests/helpers/i18n-env.js), real (its scripts/lib/dataset.js), app (its
 * app/lib/domain.js) and ownKeys, the keys built at runtime from its own vocabulary.
 */
export function defineI18nCatalog({ env, real, app, ownKeys }) {
  const { DEFAULT_LANGUAGE, LANGUAGES, TRANSLATIONS, appCode, english, placeholders, read } = env;
  const { CONFIDENCE_LEVELS, DATA_STATUSES, REGIONS } = real;
  const { COMPARE_CRITERIA, FLAG_ORDER, MEMBERSHIP, SEARCH_SCOPES } = app;

  test("languages use three-letter ISO 639-2 codes", () => {
    assert.deepEqual(Object.keys(LANGUAGES), ["eng", "spa", "fra", "deu", "por"]);
    assert.deepEqual(Object.keys(TRANSLATIONS), Object.keys(LANGUAGES));
    assert.equal(DEFAULT_LANGUAGE, "eng");
    for (const code of Object.keys(LANGUAGES)) assert.match(code, /^[a-z]{3}$/);
  });

  test("every language has exactly the same keys as English, none empty", () => {
    const expected = Object.keys(english).sort();
    for (const [code, strings] of Object.entries(TRANSLATIONS)) {
      assert.deepEqual(Object.keys(strings).sort(), expected, `${code} keys differ from eng`);
      for (const [key, value] of Object.entries(strings)) {
        assert.ok(typeof value === "string" && value.trim() !== "", `${code}.${key} is empty`);
      }
    }
  });

  test("placeholders match across languages", () => {
    for (const [code, strings] of Object.entries(TRANSLATIONS)) {
      for (const [key, value] of Object.entries(strings)) {
        assert.deepEqual(placeholders(value), placeholders(english[key]), `${code}.${key}`);
      }
    }
  });

  test("plural keys always come in .one/.other pairs", () => {
    for (const [code, strings] of Object.entries(TRANSLATIONS)) {
      for (const key of Object.keys(strings)) {
        if (key.endsWith(".one")) assert.ok(`${key.slice(0, -4)}.other` in strings, `${code}: ${key} has no .other`);
        if (key.endsWith(".other")) assert.ok(`${key.slice(0, -6)}.one` in strings, `${code}: ${key} has no .one`);
      }
    }
  });

  test("every key used by the page exists, and no key is left unused", () => {
    const html = read("../app/index.html");
    const js = appCode();
    const used = new Set();
    for (const m of js.matchAll(/\bt\(\s*["'`]([\w.]+)["'`]/g)) used.add(m[1]);
    for (const m of html.matchAll(/data-i18n(?:-[a-z-]+)?="([\w.]+)"/g)) used.add(m[1]);
    // Keys can also be handed to helpers ("filters.region", hintKey: "filters.treatyHint"…)
    const PREFIXES = "page|lang|search|scope|btn|filters|chip|region|treaty|term|results|table|compare|chart|unit|card|footer|status";
    for (const m of js.matchAll(new RegExp(`["'\`]((?:${PREFIXES})\\.[\\w.]+)["'\`]`, "g"))) {
      if (!(m[1] in english) && `${m[1]}.one` in english) {
        used.add(`${m[1]}.one`).add(`${m[1]}.other`); // a plural base such as "unit.law"
        continue;
      }
      used.add(m[1]);
    }
    const pluralBases = [...js.matchAll(/\bplural\(\s*["'`]([\w.]+)["'`]/g)].map((m) => m[1]);
    for (const base of pluralBases) {
      used.add(`${base}.one`);
      used.add(`${base}.other`);
    }
    // Keys built at runtime: region.<id>, scope.<id>, compare.<criterion>, chip.<framework|treaty>…
    for (const key of [`chip.${MEMBERSHIP.id}`, `filters.${MEMBERSHIP.id}`, `filters.${MEMBERSHIP.id}Hint`]) used.add(key);
    for (const id of ["region", "source", "flag"]) used.add(`filters.${id}`);
    for (const region of REGIONS) used.add(`region.${region}`);
    for (const scope of SEARCH_SCOPES) used.add(`scope.${scope.id}`);
    for (const criterion of COMPARE_CRITERIA) used.add(`compare.${criterion}`);
    for (const status of DATA_STATUSES) used.add(`source.${status}`);
    for (const level of CONFIDENCE_LEVELS) used.add(`confidence.${level}`);
    for (const flag of FLAG_ORDER) used.add(`flag.${flag}`);
    for (const key of ownKeys) used.add(key);

    const missing = [...used].filter((key) => !(key in english));
    assert.deepEqual(missing, [], "keys used but not translated");
    const unused = Object.keys(english).filter((key) => !used.has(key));
    assert.deepEqual(unused, [], "translated but never used");
  });
}
