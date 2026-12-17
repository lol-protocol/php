// Shared engine behind privacy-laws/scripts/apply-research.js and copyright-laws/scripts/apply-research.js.
// Turns a research file, one fact per row (`code,field,value,conf,source`), into edits of the master CSV and of
// field_sources.csv, so that what was found by searching is not copied by hand and every value keeps its source:
//   - a country that has no law in the master yet becomes a new row (needs every required column; the name and region
//     come from a batch file with lines `CODE | name | region`, the same file the research was done from);
//   - a country that already has a law gets its empty or different cells patched (the law is the one named by a
//     `law_name` row, else the country's only law).
// Low-confidence descriptive values get the "(unconfirmed)" mark and the source's confidence says the same; the row's own
// confidence is the weakest of its facts. A row `CODE,status,NOLAW,conf,url` only reports that no law was found.
// Nothing is written when the result would not pass the project's own validation.
// The code lives in apply-research/, one file per step.
export { readBatch, readResearch, groupFacts } from "./apply-research/read.js";
export { createApplyResearch } from "./apply-research/create.js";
