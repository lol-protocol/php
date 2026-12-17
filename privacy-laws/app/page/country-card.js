// The card shown when the results are the laws of one country.
import { formatDate, t } from "../translations/i18n.js";
import { countryFileUrl } from "../lib/data.js";
import { FRAMEWORK_ORDER } from "../lib/domain.js";
import { $, app, completenessText, esc, lawDetailsHtml, pendingHtml, regionLabel, sourceDetail } from "../lib/view.js";
import { frameworkName } from "./names.js";

const badgeList = (list, extraClass = "") =>
  list.length
    ? list.map((f) => `<span class="badge${extraClass}" title="${esc(frameworkName(f))}">${esc(f)}</span>`).join("")
    : "—";

/** Frameworks the country takes part in, those it explicitly does not, and those nobody has confirmed. */
function frameworkGroups(laws) {
  const takes = [...new Set(laws.flatMap((row) => row.frameworkList))].sort(
    (a, b) => FRAMEWORK_ORDER.indexOf(a) - FRAMEWORK_ORDER.indexOf(b)
  );
  const notIn = FRAMEWORK_ORDER.filter((f) => !takes.includes(f) && laws.some((row) => row.frameworksNot.includes(f)));
  const unconfirmed = FRAMEWORK_ORDER.filter((f) => !takes.includes(f) && !notIn.includes(f));
  return { takes, notIn, unconfirmed };
}

const cell = (key, html) => `<div><dt>${esc(t(key))}</dt><dd>${html}</dd></div>`;

export function renderCountryCard() {
  const host = $("countryCard");
  const tlds = [...new Set(app.results.map((row) => row.tld))];
  if (tlds.length !== 1) {
    host.hidden = true;
    host.replaceChildren();
    return;
  }
  const country = app.data.countries.find((c) => c.tld === tlds[0]);
  const laws = app.data.rows.filter((row) => row.tld === country.tld);
  const { takes, notIn, unconfirmed } = frameworkGroups(laws);
  const notes = [...new Set(laws.map((row) => row.notes).filter(Boolean))];
  host.hidden = false;
  host.innerHTML = `
    <h2>${esc(country.name)} <span class="badge">${esc(country.code)}</span></h2>
    <dl class="card-grid">
      ${cell("card.region", esc(regionLabel(country.region)))}
      ${cell("card.laws", country.lawCount)}
      <div><dt>${esc(t("card.frameworks"))}</dt><dd class="badge-list">${badgeList(takes)}</dd></div>
      <div><dt>${esc(t("card.frameworksNot"))}</dt><dd class="badge-list">${badgeList(notIn, " badge-outline")}</dd></div>
      ${cell("card.unconfirmed", unconfirmed.length ? esc(unconfirmed.join(", ")) : "—")}
      ${cell("card.folder", `<code>countries/built/${esc(country.tld)}/</code>`)}
      ${cell("card.source", laws.map((row) => esc(sourceDetail(row))).join("<br>"))}
      ${cell("card.completeness", laws.map((row) => esc(completenessText(row))).join("<br>"))}
      ${cell("card.updated", esc(formatDate(app.data.meta.generatedAt)))}
    </dl>
    ${notes.length ? `<p class="card-notes"><strong>${esc(t("card.notes"))}:</strong> ${esc(notes.join(" · "))}</p>` : ""}
    ${laws.map(pendingHtml).join("")}
    ${laws.map((row) => lawDetailsHtml(row, laws.length === 1)).join("")}
    <p class="card-links">
      <a href="${esc(countryFileUrl(country.tld, "laws.json"))}" download>${esc(t("card.json"))}</a>
      <a href="${esc(countryFileUrl(country.tld, "laws.csv"))}" download>${esc(t("card.csv"))}</a>
    </p>`;
}
