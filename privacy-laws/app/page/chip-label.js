// The text of each active-filter chip (registered as hooks.chipLabel).
import { t } from "../translations/i18n.js";
import { app, flagLabel, regionLabel, sourceLabel } from "../lib/view.js";
import { formatRange } from "./names.js";
import { unitName } from "./unit.js";

export function chipLabel(chip) {
  switch (chip.facet) {
    case "country":
      return t("chip.country", { value: unitName(chip.value) });
    case "region":
      return regionLabel(chip.value);
    case "framework":
      return t("chip.framework", { value: chip.value });
    case "source":
      return t("chip.source", { value: sourceLabel(chip.value) });
    case "flag":
      return t("chip.flag", { value: flagLabel(chip.value) });
    case "year":
      return t("chip.year", { value: formatRange(app.state.facets.year) });
    default:
      return t("chip.language", { value: chip.value });
  }
}
