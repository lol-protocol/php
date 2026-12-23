// This module's servers for the API tests (leyes-comunes/tests/helpers/api-env.js).
import { fileURLToPath } from "node:url";
import { createApiEnv } from "../../../leyes-comunes/tests/helpers/api-env.js";
import { P } from "./profile.js";

export const env = createApiEnv(fileURLToPath(new URL("../..", import.meta.url)), P);
