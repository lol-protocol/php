// The current language and the lookups that depend on it (no DOM here).
import { TRANSLATIONS } from "./catalog.js";
import { BCP47, DEFAULT_LANGUAGE } from "./languages.js";

let current = DEFAULT_LANGUAGE;
const listeners = new Set();

export const getLanguage = () => current;
export const getLocale = () => BCP47[current];

/** `code` must already be a supported one. Call notifyLanguage() once the page is updated. */
export function setCurrent(code) {
  current = code;
}

export const notifyLanguage = () => listeners.forEach((listener) => listener(current));

export function onLanguageChange(listener) {
  listeners.add(listener);
  return () => listeners.delete(listener);
}

export function t(key, params) {
  const text = TRANSLATIONS[current][key] ?? TRANSLATIONS[DEFAULT_LANGUAGE][key] ?? key;
  if (!params) return text;
  return text.replace(/\{(\w+)\}/g, (match, name) => (name in params ? String(params[name]) : match));
}

/** Picks "<key>.one" / "<key>.other" with Intl.PluralRules for the current language. */
export function plural(key, count, params = {}) {
  const category = new Intl.PluralRules(BCP47[current]).select(count);
  const form = `${key}.${category}` in TRANSLATIONS[current] ? category : "other";
  return t(`${key}.${form}`, { count, ...params });
}

export function formatDate(iso) {
  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) return String(iso ?? "");
  // "2018-05-25" is a calendar date: format it in UTC so no time zone moves it to the 24th.
  const dateOnly = /^\d{4}-\d{2}-\d{2}$/.test(String(iso));
  return new Intl.DateTimeFormat(BCP47[current], { dateStyle: "medium", ...(dateOnly ? { timeZone: "UTC" } : {}) }).format(date);
}
