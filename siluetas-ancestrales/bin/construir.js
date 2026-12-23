#!/usr/bin/env node
// Genera lo que se commitea derivado del código:
//   dist/siluetas-ancestrales.js   un solo archivo (sin módulos) para abrir galeria.html desde el disco
//   ejemplos/*.svg                 las siluetas de ejemplo listadas en datos/ejemplos.json
// `--comprobar` no escribe nada: falla si lo commiteado no coincide con lo que saldría hoy.

import { readFileSync, writeFileSync, readdirSync, mkdirSync, existsSync } from 'node:fs';
import { dirname, join, relative, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { leerArgumentos } from './argumentos.js';
import { svgDeEjemplo } from './ejemplos.js';

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..');
// Se empaquetan el código (src/) y el catálogo (datos/catalogo/); cada módulo se nombra por su ruta desde la raíz.
const CARPETAS_DE_MODULOS = [join(RAIZ, 'src'), join(RAIZ, 'datos', 'catalogo')];
let comprobar = false;
try { comprobar = leerArgumentos(process.argv.slice(2), { booleanas: ['comprobar'] }).flag('comprobar'); } catch (e) { console.error(`Error: ${e.message}`); process.exit(2); } // `--comprobr` no debe escribir

// ---------- Empaquetado ----------

function listarModulos(dir) {
  const out = [];
  for (const e of readdirSync(dir, { withFileTypes: true })) {
    if (e.isDirectory()) out.push(...listarModulos(join(dir, e.name)));
    else if (e.name.endsWith('.js')) out.push(join(dir, e.name));
  }
  return out;
}
const clave = (ruta) => relative(RAIZ, ruta).replace(/\\/g, '/').replace(/\.js$/, '');

/** Los nombres que exporta un módulo. */
const nombresDe = async (ruta) => Object.keys(await import(pathToFileURL(ruta).href));

async function transformar(ruta) {
  let src = readFileSync(ruta, 'utf8');
  const deps = [];
  const resolver = (rel) => { const k = clave(resolve(dirname(ruta), rel)); deps.push(k); return k; };
  const reexportados = new Set();
  const extra = [];
  const reexportar = (nombres) => nombres.forEach((n) => reexportados.add(n));
  const partir = (nombres) => nombres.split(',').map((s) => s.trim()).filter(Boolean);
  src = src.replace(/^import\s*\{([^}]*)\}\s*from\s*'([^']+)';?$/gm, (_, nombres, rel) => `const {${nombres.replace(/\s+as\s+/g, ': ')}} = __m['${resolver(rel)}'];`);
  for (const [, rel] of src.matchAll(/^export\s*\*\s*from\s*'([^']+)';?$/gm)) reexportar(await nombresDe(resolve(dirname(ruta), rel)));
  src = src.replace(/^export\s*\*\s*from\s*'([^']+)';?$/gm, (_, rel) => { extra.push(`Object.assign(__e, __m['${resolver(rel)}']);`); return ''; });
  src = src.replace(/^export\s*\{([^}]*)\}\s*from\s*'([^']+)';?$/gm, (_, nombres, rel) => {
    const k = resolver(rel);
    reexportar(partir(nombres));
    for (const n of partir(nombres)) extra.push(`__e.${n} = __m['${k}'].${n};`);
    return '';
  });
  src = src.replace(/^export\s*\{([^}]*)\};?$/gm, '');
  src = src.replace(/^export\s+(const|let|function|class)\s+(\w+)/gm, '$1 $2');
  if (/^\s*(import|export)\s/m.test(src)) throw new Error(`${ruta}: forma de import/export que el empaquetador no entiende`);
  // Los nombres los da el propio módulo: leerlos del texto perdía los de `export const A = 1, B = 2` a partir del segundo.
  const exportados = (await nombresDe(ruta)).filter((n) => !reexportados.has(n));
  const cuerpo = `${src}\n${exportados.length ? `Object.assign(__e, { ${exportados.join(', ')} });\n` : ''}${extra.join('\n')}`;
  return { clave: clave(ruta), deps: [...new Set(deps)], cuerpo };
}

async function empaquetar() {
  const modulos = await Promise.all(CARPETAS_DE_MODULOS.flatMap(listarModulos).sort().map(transformar));
  const mods = Object.fromEntries(modulos.map((m) => [m.clave, m]));
  const orden = [], visto = new Set();
  const visitar = (k) => {
    if (visto.has(k)) return;
    visto.add(k);
    if (!mods[k]) throw new Error(`Módulo que no existe: ${k}`);
    for (const d of mods[k].deps) visitar(d);
    orden.push(k);
  };
  visitar('src/index');
  const partes = orden.map((k) => `__m['${k}'] = (() => {\nconst __e = {};\n${mods[k].cuerpo.trim()}\nreturn __e;\n})();`);
  return `/* Generado por bin/construir.js a partir de src/: no lo edites a mano. */\n(function (global) {\n'use strict';\nconst __m = {};\n${partes.join('\n\n')}\n\nglobal.SiluetasAncestrales = __m['src/index'];\n})(typeof globalThis !== 'undefined' ? globalThis : this);\n`;
}

// ---------- Ejemplos ----------

function ejemplos() {
  const lista = JSON.parse(readFileSync(join(RAIZ, 'datos', 'ejemplos.json'), 'utf8'));
  return lista.map((e) => [`${e.archivo}.svg`, `${svgDeEjemplo(e)}\n`]);
}

const svgs = ejemplos();
const salidas = [[join('dist', 'siluetas-ancestrales.js'), await empaquetar()], ...svgs.map(([n, s]) => [join('ejemplos', n), s])];
let mal = 0;
for (const [rel, contenido] of salidas) {
  const ruta = join(RAIZ, rel);
  const actual = existsSync(ruta) ? readFileSync(ruta, 'utf8') : null;
  if (comprobar) {
    if (actual !== contenido) { console.error(`Desactualizado: ${rel} (corre node bin/construir.js)`); mal++; }
  } else if (actual !== contenido) {
    mkdirSync(dirname(ruta), { recursive: true });
    writeFileSync(ruta, contenido);
    console.log(`Escrito ${rel}`);
  }
}
if (comprobar) {
  // Sin SVG sueltos en ejemplos/ que la lista no mencione.
  const esperados = new Set(svgs.map(([n]) => n));
  for (const f of readdirSync(join(RAIZ, 'ejemplos'))) if (f.endsWith('.svg') && !esperados.has(f)) { console.error(`Sobra ejemplos/${f}: no está en datos/ejemplos.json`); mal++; }
  if (mal) process.exit(1);
  console.log(`Al día: ${salidas.length} archivo(s).`);
}
