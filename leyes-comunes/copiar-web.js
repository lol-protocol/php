#!/usr/bin/env node
// La web (app/) y la API (api/) que privacy-laws/ y copyright-laws/ tienen iguales se escriben una sola vez, en
// leyes-comunes/web/, y este comando las copia a los dos módulos. Hacen falta las copias porque cada módulo se sirve como
// archivos estáticos desde su carpeta, sin paso de build, y no puede importar de fuera de ella.
// Sin dependencias: solo Node. Desde la raíz del repositorio:
//
//   node leyes-comunes/copiar-web.js               escribe las copias
//   node leyes-comunes/copiar-web.js --comprobar   falla si alguna no está al día (lo corre la CI)
//
// Un archivo se comparte por estar en web/: si deja de ser igual en los dos módulos, sácalo de ahí. app/index.html es casi igual:
// sale de plantillas/index.html (ver plantillas/pagina.js).
import { existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from "node:fs";
import { dirname, join, relative, resolve, sep } from "node:path";
import { fileURLToPath } from "node:url";
import { MODULOS } from "./comprobar-copias.js";
import { cliArgs } from "./js/cli-args.js";
import { pagina } from "./plantillas/pagina.js";

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), "..");

const PLANTILLA = "leyes-comunes/plantillas/index.html";

/**
 * Las copias que faltan o no son iguales a su fuente: [{ fuente, copia, contenido }], con rutas relativas a la raíz. Las páginas
 * llevan textos del catálogo de cada módulo, que es en parte una copia: solo se miran cuando lo demás está al día.
 */
export async function desactualizadas(raiz = RAIZ) {
  const distintas = (copias) => copias.filter(({ copia, contenido }) => !existsSync(join(raiz, copia)) || !readFileSync(join(raiz, copia)).equals(contenido));
  const deWeb = distintas(copiasDeWeb(raiz));
  if (deWeb.length || !existsSync(join(raiz, PLANTILLA))) return deWeb;
  return distintas(await Promise.all(MODULOS.map(async (modulo) => ({ fuente: PLANTILLA, copia: `${modulo}/app/index.html`, contenido: Buffer.from(await pagina(raiz, modulo)) }))));
}

function copiasDeWeb(raiz) {
  const web = join(raiz, "leyes-comunes", "web");
  const archivos = readdirSync(web, { recursive: true, withFileTypes: true }).filter((e) => e.isFile());
  return archivos
    .map((e) => relative(web, join(e.parentPath, e.name)).split(sep).join("/"))
    .sort()
    .flatMap((ruta) => {
      const contenido = readFileSync(join(web, ruta));
      return MODULOS.map((modulo) => ({ fuente: `leyes-comunes/web/${ruta}`, copia: `${modulo}/${ruta}`, contenido }));
    });
}

/** Escribe las copias desactualizadas y las devuelve. */
export async function copiar(raiz = RAIZ) {
  const escritas = [];
  for (let vuelta = 0; vuelta < 2; vuelta++) { // la segunda es la de las páginas
    for (const una of await desactualizadas(raiz)) {
      mkdirSync(dirname(join(raiz, una.copia)), { recursive: true });
      writeFileSync(join(raiz, una.copia), una.contenido);
      escritas.push(una);
    }
  }
  return escritas;
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) {
  const { has, positional } = cliArgs(process.argv.slice(2));
  const soloComprobar = has("comprobar");
  if (positional.length || process.argv.length > (soloComprobar ? 3 : 2)) {
    console.error("Uso: node leyes-comunes/copiar-web.js [--comprobar]");
    process.exit(2);
  }
  const lista = (await (soloComprobar ? desactualizadas() : copiar())).map(({ copia }) => `  - ${copia}`).join("\n");
  if (soloComprobar && lista) {
    console.error(`Copias que no están al día con leyes-comunes/web/ y leyes-comunes/plantillas/:\n${lista}`);
    console.error("\nEdita el archivo en leyes-comunes/web/ o plantillas/ (no la copia) y corre: node leyes-comunes/copiar-web.js");
    process.exit(1);
  }
  console.log(lista && !soloComprobar ? `Copiado:\n${lista}` : "Las copias de leyes-comunes/web/ están al día.");
}
