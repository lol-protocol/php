// Every name the page's modules use is declared, imported or a known global (the test lives in leyes-comunes/).
import { parse } from "acorn";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import { registerAppNamesTest } from "../../leyes-comunes/tests/app-names.js";

registerAppNamesTest({ root: join(dirname(fileURLToPath(import.meta.url)), ".."), parse });
