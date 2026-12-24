// This module's browser and server for the e2e tests (leyes-comunes/tests/helpers/browser.js).
import { fileURLToPath } from "node:url";
import { createBrowserEnv } from "../../../leyes-comunes/tests/helpers/browser.js";

export const { root, openApp, axeViolations } = createBrowserEnv(fileURLToPath(new URL("../..", import.meta.url)));
export { pageTest } from "../../../leyes-comunes/tests/helpers/browser.js";
export * from "../../../leyes-comunes/tests/helpers/page-helpers.js";
