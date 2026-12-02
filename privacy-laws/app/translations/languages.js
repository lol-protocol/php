// UI languages. They are handled with three-letter ISO 639-2 codes (eng, spa, fra, deu, por);
// <html lang> receives the BCP 47 equivalent. Law data is shown as published and is not translated.

export const LANGUAGES = {
  eng: "English",
  spa: "Español",
  fra: "Français",
  deu: "Deutsch",
  por: "Português",
};
export const DEFAULT_LANGUAGE = "eng";

export const BCP47 = { eng: "en", spa: "es", fra: "fr", deu: "de", por: "pt" };
const BY_ISO2 = Object.fromEntries(Object.entries(BCP47).map(([iso3, iso2]) => [iso2, iso3]));

/** "es", "es-MX", "spa" → "spa"; anything unsupported → null. */
export function normalizeLanguage(code) {
  if (!code) return null;
  const value = String(code).toLowerCase().trim();
  if (Object.hasOwn(LANGUAGES, value)) return value;
  const base = value.split(/[-_]/)[0];
  if (Object.hasOwn(LANGUAGES, base)) return base;
  return Object.hasOwn(BY_ISO2, base) ? BY_ISO2[base] : null;
}

/** ?lang= in the URL wins, then the stored preference, then the browser language. */
export function detectLanguage({ search = "", stored = null, preferred = [] } = {}) {
  const fromUrl = normalizeLanguage(new URLSearchParams(search).get("lang"));
  if (fromUrl) return fromUrl;
  const fromStorage = normalizeLanguage(stored);
  if (fromStorage) return fromStorage;
  for (const candidate of preferred) {
    const lang = normalizeLanguage(candidate);
    if (lang) return lang;
  }
  return DEFAULT_LANGUAGE;
}
