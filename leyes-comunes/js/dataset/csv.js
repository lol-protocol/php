// Reading and writing CSV and JSON files.
import { writeFileSync } from "node:fs";

/** CSV with quotes only where needed (the format of the hand-edited master and side files). */
export function writeCsv(path, columns, rows) {
  const quote = (value) => {
    const text = String(value ?? "");
    return /[",\r\n]/.test(text) || text !== text.trim() ? `"${text.replace(/"/g, '""')}"` : text;
  };
  writeFileSync(path, `${[columns.join(","), ...rows.map((r) => columns.map((c) => quote(r[c])).join(","))].join("\n")}\n`);
}

/** The reader of every CSV of the data: text -> { records, header }. `parse` is csv-parse's, which each module installs. */
export const createParseMaster = (parse) => (text) => {
  const records = parse(text, { columns: true, skip_empty_lines: true, bom: true });
  return { records, header: records.length ? Object.keys(records[0]) : [] };
};

export const jsonFile = (value) => `${JSON.stringify(value, null, 2)}\n`;

// A cell that starts with =, +, - or @ is read as a formula by spreadsheets: prefix a quote (same rule as the app's CSV export).
export const FORMULA_START = /^[=+\-@\t\r]/;

/** CSV text with every value quoted and formulas defused (the published laws.csv, same rules as the app's export). */
export function toCsv(columns, rows) {
  const quote = (value) => {
    let text = String(value ?? "");
    if (FORMULA_START.test(text)) text = `'${text}`;
    return `"${text.replace(/"/g, '""')}"`;
  };
  const lines = [columns.join(",")];
  for (const row of rows) lines.push(columns.map((c) => quote(row[c])).join(","));
  return `${lines.join("\n")}\n`;
}
