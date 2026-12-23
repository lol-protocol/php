#!/usr/bin/env node
// Comprueba que los envoltorios que privacy-laws/ y copyright-laws/ tienen a propósito idénticos (casi todos de pruebas) lo
// siguen siendo: ya se desincronizaron una vez (#140). La web y la API no están aquí: su fuente única es web/ y las copia
// copiar-web.js.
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
export const MODULOS = ["privacy-laws", "copyright-laws"];
export const COPIAS = [
  "tests/e2e/browser.js",
  "tests/translations.test.js",
  "tests/app-names.test.js",
  "tests/importer.test.js",
  "tests/verify.test.js",
  "tests/cache-texts-run.test.js",
  "tests/verify-2.test.js",
  "tests/helpers/verify-env.js",
  "tests/helpers/data-env.js",
  "tests/apply-research.test.js",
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
