#!/usr/bin/env node
// Edits the source files (jurisdictions/source/source_urls.csv, each reference URL once with an id that is the hash of the URL,
// and jurisdictions/source/field_sources.csv, which points at it) without computing a hash by hand.
//
//   npm run sources -- add <CODE> <field> <url> [--confidence=high|medium|low] [--law="law name"] [--checked=YYYY-MM-DD]
//   npm run sources -- fix       ids recomputed after a URL was edited by hand, URLs sorted, unused ones dropped
//
// Afterwards: npm run build && npm run changes
import * as dataset from "./lib/dataset.js";
import { createSources } from "../../leyes-comunes/js/sources.js";
import { runMain } from "../../leyes-comunes/js/run-main.js";

// The engine is shared with the other laws module; see ../../leyes-comunes/js/sources.js.
export const { addSource, fixSources, main } = createSources({ dataset });

runMain(import.meta.url, main);
