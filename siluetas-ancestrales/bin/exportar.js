#!/usr/bin/env node
// Convierte un SVG de siluetas-ancestrales a PNG o PDF con Chromium sin interfaz (sin dependencias de npm).
//   node bin/generar.js --semilla 7 --atuendo huaso -o huaso.svg
//   node bin/exportar.js huaso.svg huaso.png --ancho 1200
//   node bin/exportar.js huaso.svg huaso.pdf --fondo '#efe9dd'
// El navegador se busca en la variable CHROMIUM, en /opt/pw-browsers y en los nombres habituales del PATH.
// `--ancho` (px, por defecto 900) fija el ancho del PNG; el alto sale de la proporción del `viewBox`.
// Sin `--fondo` el PNG sale con fondo transparente y el PDF con fondo blanco.

import { readFileSync, writeFileSync, mkdtempSync, rmSync, existsSync, readdirSync, statSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join, extname, resolve } from 'node:path';

const args = process.argv.slice(2);
const val = (n) => { const i = args.indexOf(`--${n}`); return i >= 0 ? args[i + 1] : undefined; };
const pos = args.filter((a, i) => !a.startsWith('--') && !(i > 0 && args[i - 1].startsWith('--')));

function error(msg) { console.error(msg); process.exit(2); }

if (args.includes('--ayuda') || args.includes('-h') || pos.length < 2) {
  console.log('Uso: node bin/exportar.js entrada.svg salida.png|salida.pdf [--ancho 900] [--fondo "#efe9dd"]');
  process.exit(args.includes('--ayuda') || args.includes('-h') ? 0 : 2);
}
for (let i = 0; i < args.length; i++) {
  if (args[i].startsWith('--') && !['--ancho', '--fondo', '--ayuda'].includes(args[i])) error(`Opción desconocida: ${args[i]}. Usa --ayuda.`);
}

const [entrada, salida] = pos;
const formato = extname(salida).toLowerCase().slice(1);
if (!['png', 'pdf'].includes(formato)) error('La salida debe terminar en .png o .pdf.');
if (!existsSync(entrada)) error(`No se pudo leer ${entrada}.`);
const ancho = val('ancho') === undefined ? 900 : Number(val('ancho'));
if (!Number.isInteger(ancho) || ancho < 50 || ancho > 8000) error('--ancho debe ser un entero entre 50 y 8000.');
const fondo = val('fondo');
if (fondo !== undefined && !/^#[0-9a-fA-F]{6}$/.test(fondo)) error('--fondo debe ser un color #rrggbb.');

const svg = readFileSync(entrada, 'utf8');
const vb = /viewBox="\s*([\d.-]+)[\s,]+([\d.-]+)[\s,]+([\d.]+)[\s,]+([\d.]+)\s*"/.exec(svg.slice(0, 600));
if (!vb || !svg.trimStart().startsWith('<svg')) error(`${entrada} no parece un SVG de siluetas-ancestrales (falta el viewBox).`);
const alto = Math.round((ancho * Number(vb[4])) / Number(vb[3]));

function buscarNavegador() {
  if (process.env.CHROMIUM) return process.env.CHROMIUM;
  const base = '/opt/pw-browsers';
  if (existsSync(base)) {
    for (const d of readdirSync(base).sort().reverse()) {
      for (const sub of ['chrome-linux64/chrome', 'chrome-linux/chrome']) {
        const p = join(base, d, sub);
        if (d.startsWith('chromium') && existsSync(p) && statSync(p).isFile()) return p;
      }
    }
  }
  for (const n of ['chromium', 'chromium-browser', 'google-chrome', 'google-chrome-stable']) {
    if (spawnSync(n, ['--version'], { stdio: 'ignore' }).status === 0) return n;
  }
  return null;
}
const navegador = buscarNavegador();
if (!navegador) error('No encontré Chromium. Instálalo o define la variable CHROMIUM con la ruta del ejecutable.');

const dir = mkdtempSync(join(tmpdir(), 'siluetas-'));
try {
  const css = `@page{size:${ancho}px ${alto}px;margin:0}html,body{margin:0;padding:0;background:${fondo ?? (formato === 'pdf' ? '#ffffff' : 'transparent')}}svg{display:block;width:${ancho}px;height:${alto}px}`;
  const html = join(dir, 'p.html');
  writeFileSync(html, `<!doctype html><meta charset="utf-8"><style>${css}</style>${svg}`);
  const salidaAbs = resolve(salida);
  const base = ['--headless', '--no-sandbox', '--disable-gpu', '--hide-scrollbars', `--user-data-dir=${join(dir, 'perfil')}`];
  const modo = formato === 'png'
    ? [`--screenshot=${salidaAbs}`, `--window-size=${ancho},${alto}`, ...(fondo ? [] : ['--default-background-color=00000000'])]
    : [`--print-to-pdf=${salidaAbs}`, '--no-pdf-header-footer'];
  const r = spawnSync(navegador, [...base, ...modo, `file://${html}`], { encoding: 'utf8', timeout: 60000 });
  if (r.error || !existsSync(salidaAbs)) error(`Chromium no generó ${salida}: ${r.error?.message ?? r.stderr?.split('\n').slice(-3).join(' ')}`);
  console.error(`${salida}: ${formato.toUpperCase()}${formato === 'png' ? ` de ${ancho}×${alto} px` : ''}`);
} finally {
  rmSync(dir, { recursive: true, force: true });
}
