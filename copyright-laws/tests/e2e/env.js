// Shared setup of the end-to-end tests: opens the app once per file and loads the bundle.
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { hydrate } from "../../app/lib/data.js";
import { enrichRow } from "../../app/lib/domain.js";
import { openApp, root } from "./browser.js";

export const app = await openApp();
export const { skip } = app;

export const bundle = JSON.parse(readFileSync(join(root, "jurisdictions", "built", "index.json"), "utf-8"));
export const { rows } = hydrate(bundle, enrichRow);
export const N = rows.length;
export const J = bundle.jurisdictions.length;
export const YEARS = [...new Set(rows.map((r) => r.termYears).filter((y) => y != null))].sort((a, b) => a - b);
// A term with no "life + N years" (the Marshall Islands' recordings act) gets an "Other" bar, last on the axis.
export const OTHER = rows.some((r) => r.termYears == null) ? 1 : 0;
export const BARS = YEARS.length + OTHER;
export const PTYPES = new Set(rows.map((r) => r.protection_type)).size;
export const count = (predicate) => rows.filter(predicate).length;
export const url = (query = "") => `${app.base}?lang=eng${query ? `&${query}` : ""}`;
