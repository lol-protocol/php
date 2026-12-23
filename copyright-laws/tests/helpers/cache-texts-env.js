// This module's fixture server and runner for the cache-texts tests (leyes-comunes/tests/helpers/cache-texts-env.js).
import { fileURLToPath } from "node:url";
import { createCacheTextsEnv } from "../../../leyes-comunes/tests/helpers/cache-texts-env.js";
import { P } from "./profile.js";

export const env = createCacheTextsEnv(fileURLToPath(new URL("../..", import.meta.url)), P);
