// The test lives in leyes-comunes/tests/api-http.js; this file passes what is the module's own.
import { env } from "./helpers/api-env.js";
import { P } from "./helpers/profile.js";
import { defineApiHttp } from "../../leyes-comunes/tests/api-http.js";

defineApiHttp({ ...env, live: env, P });
