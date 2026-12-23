#!/usr/bin/env node
// Comprueba que las copias que privacy-laws/ y copyright-laws/ mantienen a propósito idénticas lo siguen
// siendo (ver «Lo que sigue duplicado» en leyes-comunes/README.md): la web se sirve como archivos
// estáticos, sin paso de build, así que no se pueden compartir, y ya se desincronizaron una vez (#140).
// Sin dependencias: solo Node. Uso, desde la raíz del repositorio:
//
//   node leyes-comunes/comprobar-copias.js
//
// Para añadir una copia nueva, ponla en COPIAS. Si una deja de ser igual a propósito, quítala de la lista
// y dilo en el README de esta carpeta.
import { existsSync, readFileSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), "..");
const MODULOS = ["privacy-laws", "copyright-laws"];
export const COPIAS = [
  "app/lib/chart.js",
  "app/lib/chart/axis.js",
  "app/lib/chart/columns.js",
  "app/lib/chart/dom.js",
  "app/lib/chart/keyboard.js",
  "app/lib/chart/render.js",
  "app/lib/chart/scale.js",
  "app/lib/chart/table.js",
  "app/lib/chart/tooltip.js",
  "app/lib/filters/facets.js",
  "app/lib/filters/search.js",
  "app/lib/filters/state.js",
  "app/lib/filters.js",
  "app/lib/util.js",
  "api/cache.php",
  "api/listing.php",
  "api/params.php",
  "api/routes.php",
  "tests/fixtures/router.php",
  "tests/fixtures/links-router.php",
  "tests/e2e/browser.js",
  "tests/e2e/page-helpers.js",
  "api/send.php",
  "app/page/events-table.js",
  "app/translations/languages.js",
  "app/translations/core.js",
  "app/translations/dom.js",
  "app/translations/i18n.js",
  "app/lib/view.js",
  "app/lib/view/chips.js",
  "app/lib/view/comparison.js",
  "app/lib/view/details.js",
  "app/lib/view/history.js",
  "app/lib/view/selection.js",
  "app/lib/view/source.js",
  "app/lib/view/state.js",
  "app/lib/view/values.js",
  "app/styles/base.css",
  "app/styles/comparison.css",
  "app/styles/search.css",
  "tests/translations.test.js",
  "tests/app-names.test.js",
  "tests/importer.test.js",
  "tests/verify.test.js",
  "tests/cache-texts-run.test.js",
  "tests/verify-2.test.js",
  "tests/helpers/verify-env.js",
  "scripts/lib/dataset/core.js",
  "tests/helpers/cache-texts-env.js",
  "tests/helpers/api-env.js",
  "tests/helpers/i18n-env.js",
  "tests/api-http.test.js",
  "tests/cache-texts-convert.test.js",
  "tests/cache-texts-fields.test.js",
  "tests/cache-texts-pdf-browser.test.js",
  "tests/cache-texts-regressions.test.js",
  "tests/cache-texts-robots.test.js",
  "scripts/verify.js",
  "tests/fixtures/law-page.html",
];

export function comprobar(raiz = RAIZ, copias = COPIAS) {
  const problemas = [];
  for (const ruta of copias) {
    const [a, b] = MODULOS.map((m) => join(raiz, m, ruta));
    const faltan = MODULOS.filter((m) => !existsSync(join(raiz, m, ruta)));
    if (faltan.length) {
      problemas.push(`${ruta}: falta en ${faltan.join(" y ")}`);
    } else if (!readFileSync(a).equals(readFileSync(b))) {
      problemas.push(`${ruta}: ya no es igual en ${MODULOS.join(" y ")}`);
    }
  }
  return problemas;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const problemas = comprobar();
  if (problemas.length) {
    console.error("Copias que se separaron:\n" + problemas.map((p) => `  - ${p}`).join("\n"));
    console.error("\nCambia las dos a la vez, o quita la copia de COPIAS en leyes-comunes/comprobar-copias.js y explícalo en el README de esa carpeta.");
    process.exit(1);
  }
  console.log(`${COPIAS.length} copias, todas iguales en ${MODULOS.join(" y ")}.`);
}
