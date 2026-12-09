// Shared by the check-links tests.
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { hasPhp } from "../../../leyes-comunes/tests/helpers/php-server.js";

export const root = join(dirname(fileURLToPath(import.meta.url)), "..", "..");
export const skip = hasPhp ? false : "php is not installed";
