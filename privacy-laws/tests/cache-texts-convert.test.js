// The test lives in leyes-comunes/tests/cache-texts-convert.js; this file passes what is the module's own.
import { env } from "./helpers/cache-texts-env.js";
import { defineCacheTextsConvert } from "../../leyes-comunes/tests/cache-texts-convert.js";

defineCacheTextsConvert(env);
