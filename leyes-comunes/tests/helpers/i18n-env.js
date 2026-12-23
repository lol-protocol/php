// Shared by the i18n tests: a minimal browser surface, a module's translations and what the tests read from its app.
import { readdirSync, readFileSync } from "node:fs";

/** @param {URL} tests the module's tests/ folder */
export async function loadI18nEnv(tests) {
  // Minimal browser surface so setLanguage()/applyTranslations() can run under Node.
  const dataset = {};
  const stored = {};
  globalThis.document = { documentElement: { lang: "", dataset }, title: "", querySelectorAll: () => [] };
  globalThis.localStorage = {
    getItem: (key) => stored[key] ?? null,
    setItem: (key, value) => {
      stored[key] = value;
    },
  };
  const i18n = await import(new URL("../app/translations/i18n.js", tests));

  const read = (path) => readFileSync(new URL(path, tests), "utf-8");
  // All the page's code (not the texts): the main file and everything under app/lib/, however it is split.
  const appCode = (dir = "../app/") =>
    readdirSync(new URL(dir, tests), { withFileTypes: true })
      .flatMap((e) => (e.isDirectory() ? (e.name === "translations" ? [] : [appCode(`${dir}${e.name}/`)]) : e.name.endsWith(".js") ? [read(`${dir}${e.name}`)] : []))
      .join("\n");
  const placeholders = (text) => [...text.matchAll(/\{(\w+)\}/g)].map((m) => m[1]).sort();
  return { ...i18n, dataset, stored, read, appCode, placeholders, english: i18n.TRANSLATIONS.eng };
}
