// The Markdown summary GitHub Actions shows for a run; outside Actions there is none to write to.
import { appendFileSync } from "node:fs";

export function appendStepSummary(lines) {
  if (process.env.GITHUB_STEP_SUMMARY) appendFileSync(process.env.GITHUB_STEP_SUMMARY, `${lines.join("\n")}\n`);
}
