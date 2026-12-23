// The test lives in leyes-comunes/tests/cache-texts-regressions.js; this file passes what is the module's own.
import { env } from "./helpers/cache-texts-env.js";
import { P } from "./helpers/profile.js";
import { defineCacheTextsRegressions } from "../../leyes-comunes/tests/cache-texts-regressions.js";

defineCacheTextsRegressions({ ...env, live: env, P });
