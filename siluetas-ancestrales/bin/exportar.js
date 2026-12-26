#!/usr/bin/env node
// Convierte un SVG de siluetas-ancestrales a PNG o PDF con Chromium sin interfaz (sin dependencias de npm).
//   node bin/generar.js --semilla 7 --atuendo huaso -o huaso.svg
//   node bin/exportar.js huaso.svg huaso.png --ancho 1200
//   node bin/exportar.js huaso.svg huaso.pdf --fondo '#efe9dd'
// El navegador se busca en la variable CHROMIUM, en /opt/pw-browsers y en los nombres habituales del PATH.
// `--ancho` (px, por defecto 900) fija el ancho del PNG; el alto sale de la proporción del `viewBox`.
// Lo intermedio va en una carpeta temporal junto a la salida, que se borra al terminar. Con el Chromium de Ubuntu (snap),
// la salida debe estar en tu carpeta personal, fuera de carpetas ocultas.
// Sin `--fondo` el PNG sale con fondo transparente y el PDF con fondo blanco.

import { copyFileSync, writeFileSync, mkdtempSync, rmSync, existsSync, readdirSync, statSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { dirname, join, extname, resolve } from 'node:path';
import { leerTexto } from './archivos.js';
import { ejecutar, leerArgumentos } from './argumentos.js';

const USO = 'Uso: node bin/exportar.js entrada.svg salida.png|salida.pdf [--ancho 900] [--fondo "#efe9dd"]';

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

/** Tamaño del lienzo según el `viewBox` del SVG, para un ancho dado. */
function altoPara(svg, ancho, entrada) {
  const vb = /viewBox="\s*([\d.-]+)[\s,]+([\d.-]+)[\s,]+([\d.]+)[\s,]+([\d.]+)\s*"/.exec(svg.slice(0, 600));
  if (!vb || !svg.trimStart().startsWith('<svg')) throw new Error(`${entrada} no parece un SVG de siluetas-ancestrales (falta el viewBox).`);
  return Math.round((ancho * Number(vb[4])) / Number(vb[3]));
}

/** Abre el SVG en Chromium y guarda la captura o el PDF. La carpeta temporal se borra aunque algo falle. */
function convertir({ svg, salida, formato, ancho, alto, fondo }) {
  const navegador = buscarNavegador();
  if (!navegador) throw new Error('No encontré Chromium. Instálalo o define la variable CHROMIUM con la ruta del ejecutable.');
  // Junto a la salida y no en /tmp: el Chromium de Ubuntu es un snap y no ve el /tmp del sistema.
  const dir = mkdtempSync(join(dirname(resolve(salida)), 'siluetas-'));
  try {
    const css = `@page{size:${ancho}px ${alto}px;margin:0}html,body{margin:0;padding:0;background:${fondo ?? (formato === 'pdf' ? '#ffffff' : 'transparent')}}svg{display:block;width:${ancho}px;height:${alto}px}`;
    const html = join(dir, 'p.html'), temporal = join(dir, `salida.${formato}`);
    writeFileSync(html, `<!doctype html><meta charset="utf-8"><style>${css}</style>${svg}`);
    const base = ['--headless', '--no-sandbox', '--disable-gpu', '--hide-scrollbars', `--user-data-dir=${join(dir, 'perfil')}`];
    const modo = formato === 'png'
      ? [`--screenshot=${temporal}`, `--window-size=${ancho},${alto}`, ...(fondo ? [] : ['--default-background-color=00000000'])]
      : [`--print-to-pdf=${temporal}`, '--no-pdf-header-footer'];
    const r = spawnSync(navegador, [...base, ...modo, `file://${html}`], { encoding: 'utf8', timeout: 60000 });
    // Chromium escribe en la carpeta temporal: así un archivo anterior con el nombre de la salida no pasa por el resultado.
    if (r.error || !existsSync(temporal)) throw new Error(`Chromium no generó ${salida}: ${r.error?.message ?? r.stderr?.split('\n').slice(-3).join(' ')}`);
    copyFileSync(temporal, resolve(salida));
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
}

ejecutar(() => {
  const { val, num, sueltos: [entrada, salida], pideAyuda } = leerArgumentos(process.argv.slice(2), { conValor: ['ancho', 'fondo'], sueltos: 2 });
  if (pideAyuda || !salida) { console.log(USO); if (!pideAyuda) process.exitCode = 2; return; }
  const formato = extname(salida).toLowerCase().slice(1);
  if (!['png', 'pdf'].includes(formato)) throw new Error('La salida debe terminar en .png o .pdf.');
  const ancho = num('ancho', 900);
  if (!Number.isInteger(ancho) || ancho < 50 || ancho > 8000) throw new Error('--ancho debe ser un entero entre 50 y 8000.');
  const fondo = val('fondo');
  if (fondo !== undefined && !/^#[0-9a-f]{6}$/i.test(fondo)) throw new Error('--fondo debe ser un color #rrggbb.');
  const svg = leerTexto(entrada);
  if (!existsSync(dirname(resolve(salida)))) throw new Error(`No se pudo escribir ${salida}: no existe la carpeta.`);
  const alto = altoPara(svg, ancho, entrada);
  convertir({ svg, salida, formato, ancho, alto, fondo });
  console.error(`${salida}: ${formato.toUpperCase()}${formato === 'png' ? ` de ${ancho}×${alto} px` : ''}`);
});
