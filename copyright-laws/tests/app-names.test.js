// Every name that app/**/*.js uses is declared, imported or a known global. The browser tests only catch a
// missing import if they happen to run that line; this reads the code instead, so it also covers the rest.
// (It was written after moving shared code into app/lib/view.js: two names were left unimported and only
// the end-to-end tests noticed.) This file is identical in privacy-laws/ and copyright-laws/
// (leyes-comunes/comprobar-copias.js keeps it that way).
import assert from "node:assert/strict";
import { readdirSync, readFileSync, statSync } from "node:fs";
import { dirname, join, relative } from "node:path";
import { fileURLToPath } from "node:url";
import test from "node:test";
import { undefinedNames } from "./helpers/names/undefined-names.js";

const ROOT = join(dirname(fileURLToPath(import.meta.url)), "..");
const APP = join(ROOT, "app");

function jsFiles(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name);
    if (statSync(path).isDirectory()) return jsFiles(path);
    return path.endsWith(".js") ? [path] : [];
  });
}


test("the checker itself notices an undeclared name and ignores the declared ones", () => {
  const src = `import { a } from "./x.js";
    const { b, c = a } = {};
    function f(d, { e } = {}) { var g = 1; for (const h of [d]) { g += h + e + b; } try {} catch (err) { return err; } return g + notDeclared; }
    const o = { key: a, [b]: c, shorthand: 1 }; o.prop; label: for (;;) { break label; }
    class K extends Object { static s = 1; m() { return this.s + missingInClass; } }
    export const z = (x) => x + document.title + Math.max(1) + y;`;
  assert.deepEqual(undefinedNames(src), ["missingInClass", "notDeclared", "y"]);
});

test("every name the page's modules use is declared, imported or a known global", () => {
  const problems = [];
  for (const file of jsFiles(APP)) {
    for (const name of undefinedNames(readFileSync(file, "utf8"))) problems.push(`${relative(ROOT, file)}: ${name}`);
  }
  assert.deepEqual(problems, []);
});
