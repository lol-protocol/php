// The summary of a run of check-links.
import { appendStepSummary } from "../step-summary.js";

export function writeStepSummary({ unit, urls, broken, warnings }) {
  const cell = (text) => String(text).replace(/\|/g, "\\|").replace(/\s+/g, " "); // a "|" or a line break would break the table
  const row = (r) => `| ${r.laws.map(cell).join("<br>")} | ${cell(r.url)} | ${cell(r.detail)} |`;
  const lines = [`### Reference links (${unit} data)`, "", `${urls.length} checked: ${broken.length} broken, ${warnings.length} warnings.`, ""];
  if (broken.length || warnings.length) {
    lines.push("| Law | URL | Problem |", "| --- | --- | --- |", ...broken.map(row), ...warnings.map(row), "");
  }
  appendStepSummary(lines);
}
