// Writing CSV and JSON files.
import { writeFileSync } from "node:fs";

/** CSV with quotes only where needed (the format of the hand-edited master and side files). */
export function writeCsv(path, columns, rows) {
  const quote = (value) => {
    const text = String(value ?? "");
    return /[",\r\n]/.test(text) || text !== text.trim() ? `"${text.replace(/"/g, '""')}"` : text;
  };
  writeFileSync(path, `${[columns.join(","), ...rows.map((r) => columns.map((c) => quote(r[c])).join(","))].join("\n")}\n`);
}

/** Text of a CSV → { records, header }, with `parse`, the csv-parse of the calling module (this folder has no packages). */
export const makeParseMaster = (parse) => (text) => {
  const records = parse(text, { columns: true, skip_empty_lines: true, bom: true });
  return { records, header: records.length ? Object.keys(records[0]) : [] };
};
export const jsonFile = (value) => `${JSON.stringify(value, null, 2)}\n`;

// A cell that starts with =, +, - or @ is read as a formula by spreadsheets: prefix a quote (same rule as the app's CSV export).
export const FORMULA_START = /^[=+\-@\t\r]/;

/** The published CSV (laws.csv of each folder): every cell quoted, formulas neutralised. */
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
