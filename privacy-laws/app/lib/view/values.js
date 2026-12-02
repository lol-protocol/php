// How one value, date, link or label is drawn.
import { formatDate, getLanguage, t } from "../../translations/i18n.js";
import { loadTranslations } from "../data.js";
import { FIELD_LABEL_KEYS } from "../domain.js";
import { app, esc } from "./state.js";

// "Not specified" (or an empty cell) is shown muted and in the interface language, so real data stands out.
export const NOT_SPECIFIED = /^(not specified|—|-)?$/i;

export const valueHtml = (value) => {
  const text = String(value ?? "").trim();
  if (NOT_SPECIFIED.test(text)) return `<span class="muted">${esc(t("value.notSpecified"))}</span>`;
  // Descriptive values have a machine translation in the interface language: show it, marked, with the original on hover.
  const translated = app.translations[text];
  if (!translated) return esc(value);
  const note = t("value.machineTitle", { original: text });
  return `${esc(translated)} <span class="mt" role="img" aria-label="${esc(note)}" title="${esc(note)}">${esc(t("value.machineLabel"))}</span>`;
};
/** Loads the translations of the current language (none for English). */

export const syncTranslations = async () => {
  app.translations = await loadTranslations(getLanguage());
};

export const dateHtml = (iso) => `<time datetime="${esc(iso)}">${esc(formatDate(iso))}</time>`;
/** "www.example.org" → "example.org": shows where a link leads (official site, WIPO Lex, a law firm…). */

export const hostOf = (url) => {
  try {
    return new URL(url).hostname.replace(/^www\./, "");
  } catch {
    return "";
  }
};

// The accessible name starts with the visible text (the host), as WCAG 2.5.3 "Label in Name" asks:
// axe-core's label-content-name-mismatch rule fails a link whose name only ends with it.
export function sourceLink(url, lawName) {
  return url
    ? `<a href="${esc(url)}" target="_blank" rel="noopener noreferrer" class="source-link" title="${esc(t("table.open"))}" aria-label="${esc(
        `${hostOf(url)}: ${t("table.open")}: ${lawName}`
      )}">${hostOf(url).split(".").map(esc).join(".<wbr>")}<span aria-hidden="true"> ↗</span></a>`
    : valueHtml("");
}

export const sourceLabel = (status) => t(`source.${status}`);

export const flagLabel = (flag) => t(`flag.${flag}`);
/** "Web research (secondary sources) · medium confidence · checked 8 Oct 2026" */

export function fieldLabel(field) {
  const key = FIELD_LABEL_KEYS[field] ?? `compare.${field}`;
  const text = t(key);
  return text === key ? field.replace(/_/g, " ") : text;
}

export const shorten = (value, max = 140) => {
  const text = String(value ?? "").trim();
  return text.length > max ? `${text.slice(0, max - 1)}…` : text;
};
