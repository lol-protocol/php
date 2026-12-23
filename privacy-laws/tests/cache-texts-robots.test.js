// The test lives in leyes-comunes/tests/cache-texts-robots.js; this file passes what is the module's own.
import { env } from "./helpers/cache-texts-env.js";
import { P } from "./helpers/profile.js";
import { defineCacheTextsRobots } from "../../leyes-comunes/tests/cache-texts-robots.js";

defineCacheTextsRobots({ ...env, live: env, P });
