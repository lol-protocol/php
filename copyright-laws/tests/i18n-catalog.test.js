// The test lives in leyes-comunes/tests/i18n-catalog.js; this file passes what is the module's own.
import * as real from "../scripts/lib/dataset.js";
import * as app from "../app/lib/domain.js";
import { env } from "./helpers/i18n-env.js";
import { defineI18nCatalog } from "../../leyes-comunes/tests/i18n-catalog.js";

defineI18nCatalog({ env, real, app, ownKeys: app.TREATY_ORDER.map((treaty) => `treaty.${treaty}`) });
