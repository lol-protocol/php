#!/usr/bin/env node
// Replaces one reference URL by another in jurisdictions/source/copyright_laws_master.csv (linked_resources) and
// jurisdictions/source/field_sources.csv, for the day a source link dies.
//
//   npm run replace-url -- https://old.example/law.pdf https://new.example/law.pdf
//   npm run replace-url -- <old> <new> --dry      only count what would change
//
// Afterwards: npm run build && npm run changes
import * as dataset from "./lib/dataset.js";
import { createReplaceUrl } from "../../leyes-comunes/js/replace-url.js";
import { runMain } from "../../leyes-comunes/js/run-main.js";

// The replacement is shared with the other laws module; see ../../leyes-comunes/js/replace-url.js.
export const { replaceUrl, main } = createReplaceUrl({ dataset, urlField: "linked_resources" });

runMain(import.meta.url, main);
