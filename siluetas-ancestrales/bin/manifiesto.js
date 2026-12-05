#!/usr/bin/env node
// Genera `manifiesto.tsv`: una fila por archivo de la carpeta con qué hace, su lenguaje y versión compatible, sus líneas,
// su calidad y varias marcas (comentarios, datos en duro, pruebas, generado…). Es un TSV con cabecera, sin comillas ni
// saltos de línea dentro de los campos, para abrirlo en una hoja de cálculo o filtrarlo con `awk`/`cut`.
//   node bin/manifiesto.js              reescribe manifiesto.tsv
//   node bin/manifiesto.js --comprobar  falla (código 1) si manifiesto.tsv no está al día
// La leyenda de las columnas y de las marcas está en el README («Manifiesto de archivos»). Todo se calcula con reglas
// simples y repetibles (sin red ni dependencias); «calidad» y «datos en duro» son heurísticas, no un juicio de revisión.

import { readFileSync, writeFileSync, readdirSync, statSync, existsSync } from 'node:fs';
import { join, dirname, relative, extname, basename, resolve, posix } from 'node:path';
import { fileURLToPath } from 'node:url';

const RAIZ = join(dirname(fileURLToPath(import.meta.url)), '..');
const SALIDA = join(RAIZ, 'manifiesto.tsv');
const IGNORADOS = new Set(['node_modules', '.git', 'manifiesto.tsv']);
const NODE = JSON.parse(readFileSync(join(RAIZ, 'package.json'), 'utf8')).engines?.node?.replace('>=', '≥') ?? '';

const COLUMNAS = ['ruta', 'nombre', 'que_hace', 'lenguaje', 'version_compatible', 'loc_total', 'loc_codigo', 'loc_comentarios', 'loc_vacias', 'bytes', 'calidad', 'tiene_comentarios', 'pct_comentarios', 'datos_en_duro', 'pct_datos', 'generado', 'con_pruebas', 'lineas_largas', 'pendientes', 'exportaciones', 'importa', 'marcas', 'notas_calidad'];

// Lo que no se puede deducir de la primera línea del archivo (JSON, Markdown, HTML sin comentario y archivos generados).
const DESCRIPCIONES = {
  'README.md': 'Guía del proyecto: uso, opciones de la API, catálogo, colores, cobertura por país y cómo se prueba',
  'package.json': 'Metadatos del paquete (ES modules, Node ≥22, sin dependencias) y atajos de npm',
  'galeria.html': 'Galería interactiva: elige región, atuendo y rasgos, genera ropa nueva y descarga el SVG (usa dist/)',
  'prendas.html': 'Muestra cada prenda del catálogo sola y sobre un niño, un adulto y un anciano corpulento',
  'dist/siluetas-ancestrales.js': 'Paquete único para el navegador (window.SiluetasAncestrales), generado por bin/construir.js desde src/',
  'datos/paises-regiones.json': 'Mapa aproximado país → regiones y etnias del catálogo, para el informe de cobertura',
  'docs/agregar-datos.md': 'Cómo agregar atuendos, etnias y prendas al catálogo',
  'docs/vista-lateral.md': 'Plan (sin implementar) para dibujar la vista lateral',
  // Archivos sin comentario de cabecera: la descripción sale de lo que exportan o prueban.
  'pruebas/catalogo.test.js': 'Pruebas del catálogo: ids únicos y en ASCII, colores hex válidos, plantillas y ranuras que existen',
  'pruebas/colores-prendas.test.js': 'Pruebas de los perfiles de color: tintes que existen, pesos positivos y catálogos que suman 100 %',
  'pruebas/empaquetado.test.js': 'Pruebas de dist/: el paquete sin módulos da el mismo SVG que src/ y no trae import ni export',
  'pruebas/etnia.test.js': 'Pruebas de las etnias: datos válidos y estimación de región, atuendo, rasgos y año',
  'pruebas/generador.test.js': 'Pruebas del generador: semillas, filtros de región, año, sexo y clase, y qué pasa si no hay coincidencia',
  'pruebas/pose.test.js': 'Pruebas de la pose casual y la firme: variantes, rangos naturales y simetría',
  'pruebas/ropa-nueva.test.js': 'Pruebas de la ropa nueva: escotes, mangas, formas de falda y demás variantes de las plantillas',
  'pruebas/saludo.test.js': 'Pruebas del saludo: mano derecha o izquierda, altura de la mano y sin saludo',
  'pruebas/svg.test.js': 'Pruebas del SVG: cada atuendo se dibuja a varias edades y complexiones; niveles de detalle, fondo y título',
  'src/index.js': 'Punto de entrada de la biblioteca: reexporta el generador, el árbol de ascendencia y el resto de la API',
  'src/prendas/accesorio.js': 'Plantilla de prenda: accesorios (joyas, bolsos y similares)',
  'src/prendas/bandolera.js': 'Plantilla de prenda: bandolera cruzada sobre el torso',
  'src/prendas/calzado.js': 'Plantilla de prenda: calzado (zapatos, botas, sandalias)',
  'src/prendas/capa.js': 'Plantilla de prenda: capas y mantos',
  'src/prendas/chal.js': 'Plantilla de prenda: chales y estolas',
  'src/prendas/chaqueta.js': 'Plantilla de prenda: chaquetas, abrigos y prendas abiertas del torso',
  'src/prendas/cuello.js': 'Plantilla de prenda: cuellos, bufandas y adornos del cuello',
  'src/prendas/delantal.js': 'Plantilla de prenda: delantales',
  'src/prendas/drapeado.js': 'Plantilla de prenda: telas drapeadas (toga, himation, sari y similares)',
  'src/prendas/faja.js': 'Plantilla de prenda: fajas y cinturones',
  'src/prendas/falda.js': 'Plantilla de prenda: faldas (campana, sirena, globo, lápiz…)',
  'src/prendas/mono.js': 'Plantilla de prenda: monos y vestidos enteros de una pieza',
  'src/prendas/pantalon.js': 'Plantilla de prenda: pantalones, calzones y bermudas',
  'src/prendas/poncho.js': 'Plantilla de prenda: ponchos',
  'src/prendas/taparrabo.js': 'Plantilla de prenda: taparrabos y paños de cintura',
  'src/prendas/tunica.js': 'Plantilla de prenda: túnicas, camisas y vestidos de torso',
  'ejemplos/lista.json': 'Lista de ejemplos y opciones con que bin/construir.js genera los SVG de ejemplos/',
};

function archivos(dir) {
  const salida = [];
  for (const n of readdirSync(dir).sort()) {
    if (IGNORADOS.has(n)) continue;
    const p = join(dir, n);
    if (statSync(p).isDirectory()) salida.push(...archivos(p)); else salida.push(p);
  }
  return salida;
}

const LENGUAJE = { '.js': 'JavaScript (ES modules)', '.html': 'HTML', '.json': 'JSON', '.svg': 'SVG', '.md': 'Markdown', '.tsv': 'TSV' };

// Versión mínima de ECMAScript que exige alguna construcción del archivo (la más nueva que aparezca).
const CARACTERISTICAS = [
  [2024, /\bObject\.groupBy\b|\bArray\.fromAsync\b|\.toSorted\(|\.toReversed\(|\.with\(/],
  [2023, /\.findLast(Index)?\(/],
  [2022, /\.at\(-?\d|\bObject\.hasOwn\b|\bstructuredClone\b|^\s*#\w|^await\b/m],
  [2021, /\?\?=|\|\|=|&&=|\.replaceAll\(/],
  [2020, /\?\?|\?\.|\bBigInt\b|\bimport\.meta\b/],
  [2019, /\.flatMap\(|\.flat\(|Object\.fromEntries/],
  [2018, /\.\.\.\w+\s*[}\)]|\(\?<[=!]|\(\?<\w+>/],
  [2017, /\basync\b|Object\.entries|Object\.values|\.padStart\(|\.padEnd\(/],
  [2016, /\*\*|\.includes\(/],
];
function versionJs(texto) {
  const sinComentarios = texto.replace(/\/\*[\s\S]*?\*\//g, '').replace(/^\s*\/\/.*$/gm, '');
  for (const [anio, re] of CARACTERISTICAS) if (re.test(sinComentarios)) return `ES${anio}`;
  return 'ES2015';
}

/** Cuenta líneas de código, de comentario y vacías en un archivo con comentarios `//` y `/* *​/`. */
function contar(texto, ext) {
  const lineas = texto.split('\n');
  if (lineas[lineas.length - 1] === '') lineas.pop();
  let codigo = 0, comentarios = 0, vacias = 0, enBloque = false;
  for (const l of lineas) {
    const t = l.trim();
    if (!t) { vacias++; continue; }
    if (ext === '.js' || ext === '.css') {
      if (enBloque) { comentarios++; if (t.includes('*/')) enBloque = false; continue; }
      if (t.startsWith('//') || t.startsWith('#!')) { comentarios++; continue; }
      if (t.startsWith('/*')) { comentarios++; if (!t.includes('*/')) enBloque = true; continue; }
    }
    codigo++;
  }
  return { total: lineas.length, codigo, comentarios, vacias };
}

// Las marcas de pendiente se arman por partes para que este archivo no se cuente a sí mismo.
const MARCA_PENDIENTE = new RegExp(`\\b(?:${['TO' + 'DO', 'FIX' + 'ME', 'X' + 'XX'].join('|')})\\b`, 'g');

const RE_DATO = /^\s*(?:[A-Za-z_]\w*\(['"`]|\{\s*['"`\w]|\[\s*['"`\d\[{]|['"][^'"]*['"]\s*:|[A-Za-z_]\w*:\s*['"`\[{\d-]|['"`\d-][^()]*[,\]}]\s*$)/;

/** Primera línea útil de comentario (sin el shebang) o, en HTML/SVG, el <title>. */
function queHace(ruta, texto, ext) {
  if (DESCRIPCIONES[ruta]) return DESCRIPCIONES[ruta];
  let d = '';
  if (ext === '.js') {
    for (const l of texto.split('\n').slice(0, 12)) {
      const m = /^\s*\/\/\s?(.*\S)/.exec(l);
      if (m && !/^(?:node|uso|ejemplo)\b.*bin\//i.test(m[1])) { d = m[1]; if (d.endsWith(':')) d = d.slice(0, -1).replace(/^Genera lo que se commitea derivado del código$/, 'Genera dist/ y ejemplos/ (derivados del código) o los comprueba con --comprobar'); break; }
      if (l.trim() && !l.startsWith('#!') && !l.trim().startsWith('//')) break;
    }
  } else if (ext === '.svg' || ext === '.html') {
    const t = /<title>([^<]+)<\/title>/.exec(texto), de = /<desc>([^<]+)<\/desc>/.exec(texto);
    d = t ? (ext === '.svg' && de ? `${t[1]}. ${de[1]}` : t[1]) : '';
  }
  return d.replace(/\s+/g, ' ').replace(/[\t\r\n]/g, ' ').trim();
}

function importaciones(ruta, texto) {
  const res = new Set();
  for (const m of texto.matchAll(/(?:from\s+|import\s*\(\s*|import\s+)['"](\.{1,2}\/[^'"]+)['"]/g)) {
    const destino = posix.normalize(posix.join(posix.dirname(ruta), m[1]));
    res.add(destino);
  }
  return [...res];
}

function generar() {
  const rutas = archivos(RAIZ).map((p) => relative(RAIZ, p).split('\\').join('/'));
  const info = new Map();
  for (const ruta of rutas) {
    const ext = extname(ruta).toLowerCase();
    const buf = readFileSync(join(RAIZ, ruta));
    const texto = buf.toString('utf8');
    info.set(ruta, { ruta, ext, texto, bytes: buf.length, imports: ext === '.js' ? importaciones(ruta, texto) : [] });
  }
  // Pruebas: un archivo está probado si algún `pruebas/*.test.js` lo alcanza por sus imports (directos o encadenados) o
  // nombra su ruta (por ejemplo, para correr una herramienta de `bin/` como proceso).
  const pruebas = rutas.filter((r) => /^pruebas\/.*\.test\.js$/.test(r));
  const alcanzados = new Set();
  const cola = [...pruebas];
  while (cola.length) {
    const r = cola.pop();
    for (const d of info.get(r)?.imports ?? []) if (info.has(d) && !alcanzados.has(d)) { alcanzados.add(d); cola.push(d); }
  }
  const nombradas = (ruta) => pruebas.some((p) => info.get(p).texto.includes(ruta) || info.get(p).texto.includes(`'${basename(ruta)}'`));

  const filas = [];
  for (const ruta of rutas) {
    const f = info.get(ruta), { ext, texto } = f;
    const esJs = ext === '.js';
    const generado = ruta.startsWith('dist/') || (ruta.startsWith('ejemplos/') && ext === '.svg');
    const { total, codigo, comentarios, vacias } = contar(texto, ext);
    const pctCom = codigo + comentarios ? Math.round((100 * comentarios) / (codigo + comentarios)) : 0;
    let datos = 0, largas = 0;
    if (esJs) for (const l of texto.split('\n')) if (l.length > 160) largas++;
    if (esJs && !generado) for (const l of texto.split('\n')) { const t = l.trim(); if (t && !t.startsWith('//') && RE_DATO.test(l)) datos++; }
    const pctDatos = esJs && codigo ? Math.min(100, Math.round((100 * datos) / codigo)) : (ext === '.json' ? 100 : 0);
    const datosEnDuro = ext === '.json' || (esJs && !generado && (pctDatos >= 50 || /^src\/datos\//.test(ruta)));
    const pendientes = (texto.match(MARCA_PENDIENTE) ?? []).length;
    const exportaciones = esJs ? (texto.match(/^export\b/gm) ?? []).length : 0;
    const probado = esJs && !generado && (/^pruebas\/.*\.test\.js$/.test(ruta) || alcanzados.has(ruta) || nombradas(ruta));
    const tieneComentarios = esJs ? comentarios > 0 : (ext === '.md' ? false : /<!--/.test(texto));

    // Calidad 1 a 5, solo para JavaScript escrito a mano. Parte de 5 y resta 1 por cada falta: sin comentario de
    // cabecera, sin pruebas (ni directas ni por imports), más de 600 líneas de código, marcas de pendiente o
    // más de 5 líneas de más de 160 caracteres (sin contar los archivos de datos, que las tienen por su forma).
    let calidad = '-', notas = [];
    if (esJs && !generado) {
      let q = 5;
      const cabecera = texto.split('\n').slice(0, 8).some((l) => /^\s*\/\//.test(l));
      if (!cabecera) { q--; notas.push('sin comentario de cabecera'); }
      if (!probado) { q--; notas.push('sin pruebas que lo alcancen'); }
      if (codigo > 600) { q--; notas.push(`${codigo} líneas de código (más de 600)`); }
      if (pendientes) { q--; notas.push(`${pendientes} marcas de pendiente`); }
      if (largas > 5 && !datosEnDuro) { q--; notas.push(`${largas} líneas de más de 160 caracteres`); }
      calidad = String(Math.max(1, q));
    }
    const lenguaje = LENGUAJE[ext] ?? 'otro';
    const version = esJs ? `${versionJs(texto)} · Node ${NODE}` : ext === '.html' ? 'HTML5' : ext === '.svg' ? 'SVG 1.1' : ext === '.json' ? 'JSON (RFC 8259)' : ext === '.md' ? 'Markdown (GFM)' : '';
    const marcas = [
      tieneComentarios ? '📖' : '', datosEnDuro ? '🗃️' : '', generado ? '🤖' : '', probado ? '🧪' : '',
      esJs && !generado && codigo > 600 ? '🐘' : '', esJs && largas > 5 && !datosEnDuro && !generado ? '📏' : '', pendientes ? '📝' : '',
      calidad === '5' ? '⭐' : (calidad !== '-' && Number(calidad) <= 3 ? '⚠️' : ''),
      ext === '.html' ? '🌐' : '', ext === '.md' ? '📄' : '', /^bin\//.test(ruta) ? '🛠️' : '', /^pruebas\//.test(ruta) ? '✅' : '',
    ].filter(Boolean).join('');
    filas.push([
      ruta, basename(ruta), queHace(ruta, texto, ext) || '(sin descripción)', lenguaje, version, total, codigo, comentarios, vacias, f.bytes, calidad,
      tieneComentarios ? 'sí' : 'no', pctCom, datosEnDuro ? 'sí' : 'no', pctDatos, generado ? 'sí' : 'no', probado ? 'sí' : (esJs && !generado ? 'no' : '-'),
      largas, pendientes, exportaciones, f.imports.filter((d) => info.has(d)).join(';'), marcas, notas.join('; '),
    ]);
  }
  const limpia = (v) => String(v).replace(/[\t\r\n]+/g, ' ');
  return [COLUMNAS.join('\t'), ...filas.map((r) => r.map(limpia).join('\t'))].join('\n') + '\n';
}

if (import.meta.url === `file://${process.argv[1]}` || process.argv[1] === fileURLToPath(import.meta.url)) {
  const nuevo = generar();
  if (process.argv.includes('--comprobar')) {
    const actual = existsSync(SALIDA) ? readFileSync(SALIDA, 'utf8') : '';
    if (actual !== nuevo) { console.error('manifiesto.tsv no está al día: corre `node bin/manifiesto.js` y commitea lo que cambie.'); process.exit(1); }
    console.log(`Al día: ${nuevo.split('\n').length - 2} archivo(s).`);
  } else {
    writeFileSync(SALIDA, nuevo);
    console.log(`manifiesto.tsv: ${nuevo.split('\n').length - 2} archivo(s).`);
  }
}
export { generar, COLUMNAS };
