#!/usr/bin/env node
// Replaces one reference URL by another in jurisdictions/copyright_laws_master.csv (linked_resources) and
// jurisdictions/field_sources.csv, for the day a source link dies.
//
//   npm run replace-url -- https://old.example/law.pdf https://new.example/law.pdf
//   npm run replace-url -- <old> <new> --dry      only count what would change
//
// Afterwards: npm run build && npm run changes
import * as dataset from "./lib/dataset.js";
import { createReplaceUrl } from "../../leyes-comunes/replace-url-core.js";
import { runMain } from "../../leyes-comunes/run-main.js";

// The replacement is shared with the other laws module; see ../../leyes-comunes/replace-url-core.js.
export const { replaceUrl, main } = createReplaceUrl({ dataset, urlField: "linked_resources" });

runMain(import.meta.url, main);
