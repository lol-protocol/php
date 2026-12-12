// Lo común a las pruebas del navegador: el Chromium compartido, las afirmaciones y cómo abrir una página.

import { chromium } from 'playwright';
import { existsSync, readdirSync, readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

export const aqui = path.dirname(fileURLToPath(import.meta.url));
export const salida = path.resolve(aqui, '../../generado/piezas');
export const prototipo = path.resolve(aqui, '../../generado/prototipo.html');
export const axeRuta = createRequire(import.meta.url).resolve('axe-core/axe.min.js');

export const URL_JUEGO = pathToFileURL(path.join(salida, 'demo-juego.html')).href;
export const URL_PROTOTIPO = pathToFileURL(prototipo).href;

// axe no puede decidir si un texto de un solo carácter («y», «a») es una letra o un símbolo, y marca como «por
// revisar» que el texto visible esté en el nombre accesible. El nombre accesible de cada palabra revelada empieza
// por su texto visible («y, conjunción coordinante»), así que cumple 2.5.3: es un falso positivo conocido.
export const REVISAR_PERMITIDO = new Set(['label-content-name-mismatch']);

export const ETIQUETAS_AXE = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];

export function igual(esperado, obtenido, mensaje = '') {
  if (esperado !== obtenido) {
    throw new Error(`${mensaje} esperado ${JSON.stringify(esperado)}, obtenido ${JSON.stringify(obtenido)}`.trim());
  }
}

export function verdadero(condicion, mensaje) {
  if (!condicion) {
    throw new Error(mensaje);
  }
}

export const ejecutable = process.env.CHROMIUM || (existsSync('/opt/pw-browsers/chromium') ? '/opt/pw-browsers/chromium' : undefined);
export const navegador = await chromium.launch(ejecutable ? { executablePath: ejecutable } : {});
export const errores = [];

/** Abre una página con su propio contexto; recoge los errores de consola y de la página. */
export async function abrir(url, opciones = {}) {
  const contexto = await navegador.newContext({ viewport: { width: 900, height: 900 }, ...opciones });
  const pagina = await contexto.newPage();
  pagina.on('pageerror', (e) => errores.push(String(e)));
  pagina.on('console', (m) => { if (m.type() === 'error') errores.push(m.text()); });
  if (url) {
    await pagina.goto(url);
  }
  return { pagina, cerrar: () => contexto.close() };
}

export async function con(url, opciones, cuerpo) {
  const { pagina, cerrar } = await abrir(url, opciones);
  try {
    return await cuerpo(pagina);
  } finally {
    await cerrar();
  }
}

export const primera = (p) => p.locator('figure.citas-pos-juego').first();

/** El HTML de la demo sin su <script>: es lo que ve quien no tiene JavaScript. */
export function juegoSinScript() {
  return readFileSync(path.join(salida, 'demo-juego.html'), 'utf8').replace(/<script>[\s\S]*?<\/script>/, '');
}

/** Una página con la hoja del sitio y todos los fragmentos de sitio y de correo. */
export function paginaDeFragmentos() {
  const css = readFileSync(path.join(salida, 'citas-pos.css'), 'utf8');
  const carpeta = path.join(salida, 'ejemplos');
  const de = (sufijo) => readdirSync(carpeta).filter((f) => f.endsWith(sufijo)).sort().map((f) => readFileSync(path.join(carpeta, f), 'utf8')).join('\n');
  return `<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light dark"><title>Fragmentos de sitio y de correo</title>`
    + `<style>body{margin:0;padding:20px;background:#d9d9de;color:#1d1d22}@media(prefers-color-scheme:dark){body{background:#0c0c10;color:#ececf1}}${css}</style></head>`
    + `<body><main><h1>Fragmentos</h1><h2>Sitio</h2>${de('.sitio.html')}<h2>Correo</h2>${de('.correo.html')}</main></body></html>`;
}

export async function auditar(pagina) {
  await pagina.addScriptTag({ path: axeRuta });
  const r = await pagina.evaluate((etiquetas) => axe.run(document, { runOnly: { type: 'tag', values: etiquetas }, resultTypes: ['violations', 'incomplete'] }), ETIQUETAS_AXE);
  const detalle = (v) => `${v.id} (${v.nodes.length}): ${v.nodes.slice(0, 2).map((n) => n.target.join(' ')).join(' | ')}`;
  verdadero(r.violations.length === 0, `axe encontró violaciones: ${r.violations.map(detalle).join('; ')}`);
  const sinPermiso = r.incomplete.filter((v) => !REVISAR_PERMITIDO.has(v.id));
  verdadero(sinPermiso.length === 0, `axe dejó cosas por revisar que no están permitidas: ${sinPermiso.map(detalle).join('; ')}`);
}

export const pruebas = [];
export const prueba = (nombre, cuerpo) => pruebas.push([nombre, cuerpo]);
