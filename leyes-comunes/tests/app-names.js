// Every name that app/**/*.js uses is declared, imported or a known global. The browser tests only catch a
// missing import if they happen to run that line; this reads the code instead, so it also covers the rest.
// Shared by privacy-laws/ and copyright-laws/: each one's tests/app-names.test.js calls registerAppNamesTest.
import assert from "node:assert/strict";
import { readdirSync, readFileSync, statSync } from "node:fs";
import { join, relative } from "node:path";
import test from "node:test";
import { undefinedNames } from "./helpers/names/undefined-names.js";

function jsFiles(dir) {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name);
    if (statSync(path).isDirectory()) return jsFiles(path);
    return path.endsWith(".js") ? [path] : [];
  });
}

/** `root` is the module's folder; `parse` is the acorn that module installed. */
export function registerAppNamesTest({ root, parse }) {
  test("the checker itself notices an undeclared name and ignores the declared ones", () => {
    const src = `import { a } from "./x.js";
      const { b, c = a } = {};
      function f(d, { e } = {}) { var g = 1; for (const h of [d]) { g += h + e + b; } try {} catch (err) { return err; } return g + notDeclared; }
      const o = { key: a, [b]: c, shorthand: 1 }; o.prop; label: for (;;) { break label; }
      class K extends Object { static s = 1; m() { return this.s + missingInClass; } }
      export const z = (x) => x + document.title + Math.max(1) + y;`;
    assert.deepEqual(undefinedNames(src, parse), ["missingInClass", "notDeclared", "y"]);
  });

  test("every name the page's modules use is declared, imported or a known global", () => {
    const problems = [];
    for (const file of jsFiles(join(root, "app"))) {
      for (const name of undefinedNames(readFileSync(file, "utf8"), parse)) problems.push(`${relative(root, file)}: ${name}`);
    }
    assert.deepEqual(problems, []);
  });
}
