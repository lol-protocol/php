// The entries of the data (countries or jurisdictions) and their memberships, as the page names them.
import { t } from "../translations/i18n.js";
import { MEMBERSHIP } from "../lib/domain.js";
import { $, app, esc } from "../lib/view.js";

export const unitOf = (tld) => app.data.units.find((unit) => unit.tld === tld);

export const unitName = (tld) => unitOf(tld)?.name ?? tld.toUpperCase();

/** The full name of a framework or treaty. */
export const memberName = (id) => t(`${MEMBERSHIP.id}.${id}`);

/** The suggestions of the search box. */
export function renderUnitList() {
  $("countryList").innerHTML = app.data.units.map((unit) => `<option value="${esc(unit.name)}"></option>`).join("");
}
