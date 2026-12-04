// Small lookups that several parts of the page need.
import { t } from "../translations/i18n.js";
import { app } from "../lib/view.js";

export const treatyName = (treaty) => t(`treaty.${treaty}`);

export const termLabel = (bucket) =>
  bucket === "other" ? t("term.unspecified") : t("term.life", { years: bucket.replace("life-", "") });

export const jurisdictionName = (tld) => app.data.jurisdictions.find((j) => j.tld === tld)?.name ?? tld.toUpperCase();
