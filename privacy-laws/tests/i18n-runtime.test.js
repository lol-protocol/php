// The test lives in leyes-comunes/tests/i18n-runtime.js; this file passes what is the module's own.
import { env } from "./helpers/i18n-env.js";
import { defineI18nRuntime } from "../../leyes-comunes/tests/i18n-runtime.js";

defineI18nRuntime({ env, countryLabel: "Country" });
