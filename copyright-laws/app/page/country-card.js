// The card shown when the results are the laws of one jurisdiction.
import { formatDate, t } from "../translations/i18n.js";
import { jurisdictionFileUrl } from "../lib/data.js";
import { TREATY_ORDER } from "../lib/domain.js";
import { $, app, completenessText, esc, lawDetailsHtml, pendingHtml, regionLabel, sourceDetail } from "../lib/view.js";
import { treatyName } from "./names.js";

const badgeList = (list, extraClass = "") =>
  list.length
    ? list.map((treaty) => `<span class="badge${extraClass}" title="${esc(treatyName(treaty))}">${esc(treaty)}</span>`).join("")
    : "—";

/** Treaties the jurisdiction belongs to, those it is explicitly not party to, and those nobody has confirmed. */
function treatyGroups(laws) {
  const joined = [...new Set(laws.flatMap((row) => row.treaties))].sort(
    (a, b) => TREATY_ORDER.indexOf(a) - TREATY_ORDER.indexOf(b)
  );
  const notParty = TREATY_ORDER.filter((x) => !joined.includes(x) && laws.some((row) => row.treatiesNot.includes(x)));
  const unconfirmed = TREATY_ORDER.filter((x) => !joined.includes(x) && !notParty.includes(x));
  return { joined, notParty, unconfirmed };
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
  const jurisdiction = app.data.jurisdictions.find((j) => j.tld === tlds[0]);
  const laws = app.data.rows.filter((row) => row.tld === jurisdiction.tld);
  const { joined, notParty, unconfirmed } = treatyGroups(laws);
  const notes = [...new Set(laws.map((row) => row.notes).filter(Boolean))];

  host.hidden = false;
  host.innerHTML = `
    <h2>${esc(jurisdiction.name)} <span class="badge">${esc(jurisdiction.code)}</span></h2>
    <dl class="card-grid">
      ${cell("card.region", esc(regionLabel(jurisdiction.region)))}
      ${cell("card.laws", jurisdiction.lawCount)}
      <div><dt>${esc(t("card.treaties"))}</dt><dd class="badge-list">${badgeList(joined)}</dd></div>
      <div><dt>${esc(t("card.notParty"))}</dt><dd class="badge-list">${badgeList(notParty, " badge-outline")}</dd></div>
      ${cell("card.unconfirmed", unconfirmed.length ? esc(unconfirmed.join(", ")) : "—")}
      ${cell("card.folder", `<code>jurisdictions/built/${esc(jurisdiction.tld)}/</code>`)}
      ${cell("card.source", laws.map((row) => esc(sourceDetail(row))).join("<br>"))}
      ${cell("card.completeness", laws.map((row) => esc(completenessText(row))).join("<br>"))}
      ${cell("card.updated", esc(formatDate(app.data.meta.generatedAt)))}
    </dl>
    ${notes.length ? `<p class="card-notes"><strong>${esc(t("card.notes"))}:</strong> ${esc(notes.join(" · "))}</p>` : ""}
    ${laws.map(pendingHtml).join("")}
    ${laws.map((row) => lawDetailsHtml(row, laws.length === 1)).join("")}
    <p class="card-links">
      <a href="${esc(jurisdictionFileUrl(jurisdiction.tld, "laws.json"))}" download>${esc(t("card.json"))}</a>
      <a href="${esc(jurisdictionFileUrl(jurisdiction.tld, "laws.csv"))}" download>${esc(t("card.csv"))}</a>
    </p>`;
}
