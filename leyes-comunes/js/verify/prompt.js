// The task files and the prompt an agent (or a person) follows for each country.
import { mkdirSync, writeFileSync } from "node:fs";
import { join } from "node:path";

/** Writes tasks/<code>.json and PROMPT.md under `dir`; returns the `solo` list for the workflow. */
export function writePlan(plan, dir, { texts = "<folder with the downloaded texts>", project = "" } = {}) {
  mkdirSync(join(dir, "tasks"), { recursive: true });
  mkdirSync(join(dir, "out"), { recursive: true });
  for (const country of plan) {
    writeFileSync(join(dir, "tasks", `${country.code}.json`), `${JSON.stringify({ country: country.code.toUpperCase(), unconfirmed: country.values }, null, 1)}\n`);
  }
  writeFileSync(join(dir, "PROMPT.md"), promptFor(dir, texts, project));
  return plan.map((c) => c.code).join(",");
}

function promptFor(dir, texts, project) {
  return `# Verify the "unconfirmed" values of ${project || "the dataset"} against their source texts

You check values of a laws dataset against page texts already downloaded to disk. No web access is needed or allowed.

- Task files: ${dir}/tasks/<code>.json (country code, and the list of {law, field, current} values currently marked unconfirmed).
- Downloaded pages: ${texts}/<folder of the module>/cache/<code>/texts/ (lower-case code). index.json maps each .md file to its law ("law", which ends with the dataset field in parentheses when the page backs one field) and its "source" URL. Entries with status "error" or "skipped" have no text.
- Read the .md files with Grep/Read. For EACH value look in the texts of that law: if a page supports the current value or lets you correct it, write the supported value (English, concise, at most 220 characters, with article or section numbers only when the text gives them; translate if the text is not English).

Rules
- Never invent. A value must be supported by text you actually read in those files. If no text covers it, write nothing (no UNKNOWN rows).
- Confidence: high = the text states it plainly; medium = the text implies it or a reliable summary states it; low = weak (low is ignored by \`verify apply\`).
- source = the exact "source" URL of the file you read (from index.json).
- Output one CSV per country to ${dir}/out/<code>.csv, header exactly \`code,field,value,conf,source\` (code upper-case). A country with several laws gets a \`law_name\` row (field law_name, value = the exact law name, conf high) BEFORE the rows of each law. Quote values that contain commas.
- Finish with counts: confirmed / corrected / no evidence.
`;
}
