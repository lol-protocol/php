// The test lives in leyes-comunes/tests/cache-texts-fields.js; this file passes what is the module's own.
import { env } from "./helpers/cache-texts-env.js";
import { P } from "./helpers/profile.js";
import { defineCacheTextsFields } from "../../leyes-comunes/tests/cache-texts-fields.js";

defineCacheTextsFields({ ...env, live: env, P });
