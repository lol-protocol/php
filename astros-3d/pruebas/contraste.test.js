'use strict';

// Contraste de los colores de index.html (WCAG 2.1 AA): texto normal 4,5:1 y componentes de interfaz 3:1.
// Lo cazó el auditor de accesibilidad: en el tema oscuro, el botón del astro seleccionado llevaba texto blanco
// sobre azul claro, con 2,4:1.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const HTML = fs.readFileSync(path.join(__dirname, '..', 'index.html'), 'utf8');
const CSS = (HTML.match(/<style>([\s\S]*?)<\/style>/) || [])[1].replace(/\/\*[\s\S]*?\*\//g, '');

// Variables CSS (--nombre: #rrggbb) de un bloque.
function variables(bloque) {
  const v = {};
  for (const m of bloque.matchAll(/--([a-z-]+):\s*(#[0-9a-fA-F]{6})\s*;/g)) v[m[1]] = m[2].toLowerCase();
  return v;
}

function bloqueDe(cabecera) {
  const i = CSS.indexOf(cabecera);
  assert.ok(i >= 0, `no encuentro ${cabecera} en el CSS`);
  const abre = CSS.indexOf('{', i);
  let nivel = 0;
  for (let k = abre; k < CSS.length; k++) {
    if (CSS[k] === '{') nivel++;
    if (CSS[k] === '}' && --nivel === 0) return CSS.slice(abre + 1, k);
  }
  throw new Error(`bloque sin cerrar: ${cabecera}`);
}

const claro = variables(bloqueDe(':root {'));
const oscuroMedia = variables(bloqueDe(':root:not([data-theme="light"]) {'));
const oscuroForzado = variables(bloqueDe(':root[data-theme="dark"] {'));
const oscuro = Object.assign({}, claro, oscuroMedia);

function luminancia(hex) {
  const canal = i => {
    const c = parseInt(hex.slice(1 + 2 * i, 3 + 2 * i), 16) / 255;
    return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
  };
  return 0.2126 * canal(0) + 0.7152 * canal(1) + 0.0722 * canal(2);
}

function contraste(a, b) {
  const [x, y] = [luminancia(a), luminancia(b)].sort((p, q) => q - p);
  return (x + 0.05) / (y + 0.05);
}

const TEMAS = { claro: claro, oscuro: oscuro };

test('la fórmula de contraste da los valores de referencia (negro sobre blanco = 21:1)', () => {
  assert.ok(Math.abs(contraste('#000000', '#ffffff') - 21) < 1e-9);
  assert.ok(Math.abs(contraste('#ffffff', '#ffffff') - 1) < 1e-9);
  assert.ok(Math.abs(contraste('#777777', '#ffffff') - 4.48) < 0.02, 'el gris #777 sobre blanco queda justo por debajo de 4,5');
});

test('cada tema define todos los colores que usa la página', () => {
  for (const [nombre, t] of Object.entries(TEMAS)) {
    for (const k of ['fondo', 'texto', 'texto-suave', 'panel', 'borde', 'acento', 'acento-texto', 'espacio']) {
      assert.match(t[k] || '', /^#[0-9a-f]{6}$/, `${nombre}: falta --${k}`);
    }
  }
});

test('el texto y el texto suave se leen sobre el fondo y sobre el panel (4,5:1) en los dos temas', () => {
  for (const [nombre, t] of Object.entries(TEMAS)) {
    for (const [texto, base] of [['texto', 'fondo'], ['texto', 'panel'], ['texto-suave', 'fondo'], ['texto-suave', 'panel']]) {
      const c = contraste(t[texto], t[base]);
      assert.ok(c >= 4.5, `${nombre}: ${texto} sobre ${base} = ${c.toFixed(2)}:1`);
    }
  }
});

test('el texto de lo seleccionado se lee sobre el acento (4,5:1) en los dos temas', () => {
  for (const [nombre, t] of Object.entries(TEMAS)) {
    const c = contraste(t['acento-texto'], t.acento);
    assert.ok(c >= 4.5, `${nombre}: texto sobre el acento = ${c.toFixed(2)}:1`);
  }
});

test('el acento se distingue del panel (3:1): sirve para el anillo de foco y el control deslizante', () => {
  for (const [nombre, t] of Object.entries(TEMAS)) {
    const c = contraste(t.acento, t.panel);
    assert.ok(c >= 3, `${nombre}: acento sobre panel = ${c.toFixed(2)}:1`);
  }
});

test('el tema oscuro por preferencia del sistema y el forzado con data-theme son idénticos', () => {
  assert.deepEqual(oscuroForzado, oscuroMedia, 'las dos definiciones del tema oscuro se desincronizaron');
});

test('el botón seleccionado usa el color de texto del tema, no un blanco fijo', () => {
  const regla = CSS.match(/nav button\[aria-pressed="true"\][^{]*\{([^}]*)\}/);
  assert.ok(regla, 'no encuentro la regla del botón seleccionado');
  assert.match(regla[1], /color:\s*var\(--acento-texto\)/);
  assert.doesNotMatch(regla[1], /color:\s*#fff/i);
});
