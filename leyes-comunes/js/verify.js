// Shared engine behind privacy-laws/scripts/verify.js and copyright-laws/scripts/verify.js: the repeatable part of
// checking the values marked "(unconfirmed)" against the text of their sources.
//
// The whole round, in the order it is done:
//   1. verify plan   lists the countries that still have unconfirmed values (--curated: and the never-checked rows), writes one task file per country
//                    (tasks/<code>.json: the law, the field and the current value) and the `solo` list to paste
//                    into the "Leyes - textos de las fuentes" workflow (laws-textos-oficiales.yml), plus PROMPT.md,
//                    the instructions an agent (or a person) follows for each country;
//   2. run that workflow by hand with `campos` on: it publishes the source pages as text on a data branch;
//   3. read each country's pages against its task file and write findings to out/<code>.csv
//                    (`code,field,value,conf,source`, only what a text supports);
//   4. verify apply  applies every out/*.csv: one law at a time (a country with several laws has `law_name` rows that
//                    start each law's block), only confidence medium or high, with the source of each value; a value
//                    a text confirms loses its "(unconfirmed)" mark;
//   5. npm run translations (what is new has to be translated), npm run build, npm run changes, and a PR.
// Nothing here reads a page or judges a value: that is step 3, and it stays with whoever reads the text.
// The code lives in verify/, one file per step.
export { planVerification } from "./verify/plan.js";
export { writePlan } from "./verify/prompt.js";
export { splitByLaw } from "./verify/split.js";
export { createVerify } from "./verify/create.js";
