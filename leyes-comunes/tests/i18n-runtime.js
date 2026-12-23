// The language machinery: codes, detection, fallback, storage and plurals.
import { test } from "node:test";
import assert from "node:assert/strict";

/** ctx: what is each module's own: env (its tests/helpers/i18n-env.js) and countryLabel, how it calls a country. */
export function defineI18nRuntime({ env, countryLabel }) {
  const { LANGUAGES, dataset, detectLanguage, getLanguage, normalizeLanguage, plural, setLanguage, stored, t } = env;

  test("language codes are normalised and detected (URL > storage > browser > default)", () => {
    assert.equal(normalizeLanguage("spa"), "spa");
    assert.equal(normalizeLanguage("ES-mx"), "spa");
    assert.equal(normalizeLanguage("fr"), "fra");
    assert.equal(normalizeLanguage(" DEU "), "deu");
    assert.equal(normalizeLanguage("pt_BR"), "por");
    for (const bad of ["", null, undefined, "xx", "klingon", "constructor", "__proto__", "toString"]) {
      assert.equal(normalizeLanguage(bad), null, String(bad));
    }

    assert.equal(detectLanguage({ search: "?lang=fra", stored: "spa", preferred: ["de"] }), "fra");
    assert.equal(detectLanguage({ search: "?lang=nope", stored: "spa", preferred: ["de"] }), "spa");
    assert.equal(detectLanguage({ search: "", stored: null, preferred: ["it-IT", "de-AT"] }), "deu");
    assert.equal(detectLanguage({}), "eng");
  });

  test("t() interpolates, falls back to English and then to the key", () => {
    assert.equal(getLanguage(), "eng");
    assert.equal(t("chip.country", { value: "Peru" }), `${countryLabel}: Peru`);
    assert.equal(t("chip.country", {}), `${countryLabel}: {value}`);
    assert.equal(t("does.not.exist"), "does.not.exist");
  });

  test("setLanguage switches language, <html lang> (BCP 47) and storage", () => {
    assert.equal(setLanguage("spa"), "spa");
    assert.equal(globalThis.document.documentElement.lang, "es");
    assert.equal(dataset.lang, "spa");
    assert.equal(stored.preferredLanguage, "spa");
    assert.equal(t("btn.search"), "Buscar");

    assert.equal(setLanguage("zz", { persist: false }), "eng"); // unsupported → default
    assert.equal(stored.preferredLanguage, "spa"); // not persisted
  });

  test("plurals follow each language's rules", () => {
    const forms = {};
    for (const code of Object.keys(LANGUAGES)) {
      setLanguage(code, { persist: false });
      forms[code] = [0, 1, 2].map((n) => plural("unit.law", n));
    }
    assert.deepEqual(forms.eng, ["0 laws", "1 law", "2 laws"]);
    assert.deepEqual(forms.spa, ["0 leyes", "1 ley", "2 leyes"]);
    assert.deepEqual(forms.fra, ["0 loi", "1 loi", "2 lois"]); // French: 0 is singular
    assert.deepEqual(forms.deu, ["0 Gesetze", "1 Gesetz", "2 Gesetze"]);
    assert.deepEqual(forms.por, ["0 lei", "1 lei", "2 leis"]); // pt: 0 takes the singular
    setLanguage("eng", { persist: false });
  });
}
