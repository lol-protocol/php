import { fixtures, php, script, skip } from "./helpers/cache-texts-env.js";
import { defineCacheTextsConvert } from "../../leyes-comunes/tests/cache-texts-convert.js";

defineCacheTextsConvert({ fixtures, php, script, skip });
