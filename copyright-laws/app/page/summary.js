// The results line.
import { plural, t } from "../translations/i18n.js";
import { UNIT } from "../lib/domain.js";
import { $, app } from "../lib/view.js";

export function renderSummary() {
  $("resultsSummary").textContent = t("results.summary", {
    shown: app.results.length,
    total: app.data.rows.length,
    countries: plural(UNIT.label, new Set(app.results.map((row) => row.tld)).size),
  });
}
