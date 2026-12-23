// The test lives in leyes-comunes/tests/cache-texts-run.js; this file passes what is the module's own.
import { env } from "./helpers/cache-texts-env.js";
import { defineCacheTextsRun } from "../../leyes-comunes/tests/cache-texts-run.js";

defineCacheTextsRun(env);
