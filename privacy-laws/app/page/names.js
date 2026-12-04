// Small lookups that several parts of the page need.
import { t } from "../translations/i18n.js";
import { app } from "../lib/view.js";

export const frameworkName = (framework) => t(`framework.${framework}`);

export const countryName = (tld) => app.data.countries.find((c) => c.tld === tld)?.name ?? tld.toUpperCase();

export function formatRange({ from, to }) {
  if (from != null && to != null) return `${from}–${to}`;
  return from != null ? `≥ ${from}` : `≤ ${to}`;
}
