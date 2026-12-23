// How the page names a term of protection.
import { t } from "../translations/i18n.js";

export const termLabel = (bucket) =>
  bucket === "other" ? t("term.unspecified") : t("term.life", { years: bucket.replace("life-", "") });
