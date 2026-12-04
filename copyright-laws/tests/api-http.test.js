// The test lives in leyes-comunes/tests/api-http.js; this file passes what is the module's own.
import { get, root, skip } from "./helpers/api-env.js";
import * as live from "./helpers/api-env.js";
import { P } from "./helpers/profile.js";
import { defineApiHttp } from "../../leyes-comunes/tests/api-http.js";

defineApiHttp({ get, root, skip, live, P });
