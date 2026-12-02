// Shared engine behind privacy-laws/scripts/record-changes.js and copyright-laws/scripts/record-changes.js:
// compares the master CSV with a git revision and appends what changed to changes.csv (with --check it records
// nothing and fails when the CSV differs in ways changes.csv does not mention). Options and usage are documented in
// each project's script, which is the one that runs. What differs between the two projects, their own
// ./lib/dataset.js (paths and columns of their CSVs), is passed in via createRecordChanges().
// The code lives in record-changes/, one file per step.
export { followRenames, unrecorded } from "./record-changes/compare.js";
export { createRecordChanges } from "./record-changes/create.js";
