// Everything that touches the page: translating the markup, remembering the choice, the language <select>.
import { BCP47, DEFAULT_LANGUAGE, LANGUAGES, detectLanguage, normalizeLanguage } from "./languages.js";
import { getLanguage, notifyLanguage, onLanguageChange, setCurrent, t } from "./core.js";

const STORAGE_KEY = "preferredLanguage";

export function applyTranslations(root = document) {
  root.querySelectorAll("[data-i18n]").forEach((node) => {
    node.textContent = t(node.dataset.i18n);
  });
  for (const attribute of ["placeholder", "aria-label", "title"]) {
    root.querySelectorAll(`[data-i18n-${attribute}]`).forEach((node) => {
      node.setAttribute(attribute, t(node.getAttribute(`data-i18n-${attribute}`)));
    });
  }
  document.title = t("page.title");
}

function readStored() {
  try {
    return localStorage.getItem(STORAGE_KEY);
  } catch {
    return null;
  }
}

export function setLanguage(code, { persist = true } = {}) {
  const lang = normalizeLanguage(code) ?? DEFAULT_LANGUAGE;
  document.documentElement.lang = BCP47[lang];
  document.documentElement.dataset.lang = lang;
  setCurrent(lang);
  applyTranslations();
  if (persist) {
    try {
      localStorage.setItem(STORAGE_KEY, lang);
    } catch {
      // storage can be unavailable (private mode); the choice then lasts for this page only
    }
  }
  notifyLanguage();
  return lang;
}

export function initLanguage() {
  const lang = detectLanguage({
    search: location.search,
    stored: readStored(),
    preferred: navigator.languages ?? [navigator.language],
  });
  return setLanguage(lang, { persist: false });
}

export function bindLanguageSelect(select) {
  if (!select.options.length) {
    for (const [code, name] of Object.entries(LANGUAGES)) {
      const option = new Option(name, code);
      option.lang = BCP47[code];
      select.add(option);
    }
  }
  select.value = getLanguage();
  select.addEventListener("change", () => setLanguage(select.value));
  onLanguageChange((lang) => {
    select.value = lang;
  });
}
