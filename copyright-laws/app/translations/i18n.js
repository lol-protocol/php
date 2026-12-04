// Public entry point of the UI translations: the app and the tests import everything from here.
// The pieces: languages.js (codes and detection), catalog.js (the texts, one folder per language),
// core.js (current language, t, plural, dates) and dom.js (markup, storage, language <select>).
export { BCP47, DEFAULT_LANGUAGE, LANGUAGES, detectLanguage, normalizeLanguage } from "./languages.js";
export { TRANSLATIONS } from "./catalog.js";
export { formatDate, getLanguage, getLocale, onLanguageChange, plural, t } from "./core.js";
export { applyTranslations, bindLanguageSelect, initLanguage, setLanguage } from "./dom.js";
