// Shared by the i18n tests: a minimal browser surface, the translations module and what the tests read from the app.
import { readdirSync, readFileSync } from "node:fs";

// Minimal browser surface so setLanguage()/applyTranslations() can run under Node.
export const dataset = {};
export const stored = {};
globalThis.document = {
  documentElement: { lang: "", dataset },
  title: "",
  querySelectorAll: () => [],
};
globalThis.localStorage = {
  getItem: (key) => stored[key] ?? null,
  setItem: (key, value) => {
    stored[key] = value;
  },
};

export const {
  DEFAULT_LANGUAGE,
  LANGUAGES,
  TRANSLATIONS,
  detectLanguage,
  getLanguage,
  normalizeLanguage,
  plural,
  setLanguage,
  t,
} = await import("../../app/translations/i18n.js");

export const read = (path) => readFileSync(new URL(path, new URL("../", import.meta.url)), "utf-8");
// All the page's code (not the texts): the main file and everything under app/lib/, however it is split.
export const appCode = (dir = "../app/") =>
  readdirSync(new URL(dir, new URL("../", import.meta.url)), { withFileTypes: true })
    .flatMap((e) => (e.isDirectory() ? (e.name === "translations" ? [] : [appCode(`${dir}${e.name}/`)]) : e.name.endsWith(".js") ? [read(`${dir}${e.name}`)] : []))
    .join("\n");
export const english = TRANSLATIONS.eng;
export const placeholders = (text) => [...text.matchAll(/\{(\w+)\}/g)].map((m) => m[1]).sort();
