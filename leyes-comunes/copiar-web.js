#!/usr/bin/env node
// La web (app/) y la API (api/) que privacy-laws/ y copyright-laws/ tienen iguales se escriben una sola vez, en
// leyes-comunes/web/, y este comando las copia a los dos módulos. Hacen falta las copias porque cada módulo se sirve como
// archivos estáticos desde su carpeta, sin paso de build, y no puede importar de fuera de ella.
// Sin dependencias: solo Node. Desde la raíz del repositorio:
//
//   node leyes-comunes/copiar-web.js               escribe las copias
//   node leyes-comunes/copiar-web.js --comprobar   falla si alguna no está al día (lo corre la CI)
//
// Un archivo se comparte por estar en web/: si deja de ser igual en los dos módulos, sácalo de ahí.
import { existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from "node:fs";
import { dirname, join, relative, resolve, sep } from "node:path";
import { fileURLToPath } from "node:url";
import { MODULOS } from "./comprobar-copias.js";
import { cliArgs } from "./js/cli-args.js";

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), "..");

/** Las copias que faltan o no son iguales a su fuente: [{ fuente, copia }], con rutas relativas a la raíz. */
export function desactualizadas(raiz = RAIZ) {
  const web = join(raiz, "leyes-comunes", "web");
  const archivos = readdirSync(web, { recursive: true, withFileTypes: true }).filter((e) => e.isFile());
  return archivos
    .map((e) => relative(web, join(e.parentPath, e.name)).split(sep).join("/"))
    .sort()
    .flatMap((ruta) => MODULOS.map((modulo) => ({ fuente: `leyes-comunes/web/${ruta}`, copia: `${modulo}/${ruta}` })))
    .filter(({ fuente, copia }) => !existsSync(join(raiz, copia)) || !readFileSync(join(raiz, fuente)).equals(readFileSync(join(raiz, copia))));
}

/** Escribe las copias desactualizadas y las devuelve. */
export function copiar(raiz = RAIZ) {
  const pendientes = desactualizadas(raiz);
  for (const { fuente, copia } of pendientes) {
    mkdirSync(dirname(join(raiz, copia)), { recursive: true });
    writeFileSync(join(raiz, copia), readFileSync(join(raiz, fuente)));
  }
  return pendientes;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const { has, positional } = cliArgs(process.argv.slice(2));
  const soloComprobar = has("comprobar");
  if (positional.length || process.argv.length > (soloComprobar ? 3 : 2)) {
    console.error("Uso: node leyes-comunes/copiar-web.js [--comprobar]");
    process.exit(2);
  }
  const lista = (soloComprobar ? desactualizadas() : copiar()).map(({ copia }) => `  - ${copia}`).join("\n");
  if (soloComprobar && lista) {
    console.error(`Copias que no son iguales a leyes-comunes/web/:\n${lista}`);
    console.error("\nEdita el archivo en leyes-comunes/web/ (no la copia) y corre: node leyes-comunes/copiar-web.js");
    process.exit(1);
  }
  console.log(lista && !soloComprobar ? `Copiado:\n${lista}` : "Las copias de leyes-comunes/web/ están al día.");
}
