// Checks of field_sources.csv against the master CSV (the rules are shared; see leyes-comunes/js/dataset/validate-sources.js).
import { createValidateSources } from "../../../../leyes-comunes/js/dataset.js";
import { COLUMNS, META_FIELDS, TRANSLATED_FIELDS } from "./constants.js";

export const validateSources = createValidateSources({ columns: COLUMNS, metaFields: META_FIELDS, translatedFields: TRANSLATED_FIELDS, unit: "jurisdiction" });
