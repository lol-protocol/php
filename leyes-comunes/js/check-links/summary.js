// The Markdown summary GitHub Actions shows for the run (only when GITHUB_STEP_SUMMARY is set).
import { appendFileSync } from "node:fs";

export function writeStepSummary({ unit, urls, broken, warnings }) {
  if (!process.env.GITHUB_STEP_SUMMARY) return;
  const cell = (text) => String(text).replace(/\|/g, "\\|").replace(/\s+/g, " "); // a "|" or a line break would break the table
  const row = (r) => `| ${r.laws.map(cell).join("<br>")} | ${cell(r.url)} | ${cell(r.detail)} |`;
  const lines = [`### Reference links (${unit} data)`, "", `${urls.length} checked: ${broken.length} broken, ${warnings.length} warnings.`, ""];
  if (broken.length || warnings.length) {
    lines.push("| Law | URL | Problem |", "| --- | --- | --- |", ...broken.map(row), ...warnings.map(row), "");
  }
  appendFileSync(process.env.GITHUB_STEP_SUMMARY, `${lines.join("\n")}\n`);
}
