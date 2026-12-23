// The text of each active-filter chip (registered as hooks.chipLabel).
import { t } from "../translations/i18n.js";
import { app } from "../lib/view.js";
import { chipText } from "./chip-common.js";
import { formatRange } from "./names.js";

export const chipLabel = (chip) =>
  chipText(chip, {
    year: () => t("chip.year", { value: formatRange(app.state.facets.year) }),
    language: (value) => t("chip.language", { value }),
  });
