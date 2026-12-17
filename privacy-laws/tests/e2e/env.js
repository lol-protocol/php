// Shared setup of the end-to-end tests: opens the app once per file and loads the bundle.
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { openApp, root } from "./browser.js";

export const app = await openApp();
export const { skip } = app;

export const bundle = JSON.parse(readFileSync(join(root, "countries", "built", "index.json"), "utf-8"));
export const laws = bundle.countries.flatMap((c) => c.laws.map((law) => ({ ...law, tld: c.tld, region: c.region })));
export const TOTAL = laws.length;
export const having = (...frameworks) => laws.filter((l) => frameworks.every((f) => l.frameworks.split("/").includes(f))).length;
export const url = (query = "") => `${app.base}?lang=eng${query ? `&${query}` : ""}`;
