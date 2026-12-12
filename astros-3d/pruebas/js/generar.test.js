'use strict';

// Valores derivados y formatos de herramientas/generar.js, y que lo committeado esté al día con el JSON.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { spawnSync } = require('node:child_process');
const path = require('node:path');

const RAIZ = path.join(__dirname, '..', '..');
const G = require(path.join(RAIZ, 'herramientas', 'generar.js'));
const DATOS = JSON.parse(fs.readFileSync(path.join(RAIZ, 'datos', 'estatico', 'astros.json'), 'utf8'));

const porId = id => G.ajustarDerivados(DATOS.astros.find(a => a.id === id));

test('numero usa coma decimal y punto de miles', () => {
  assert.equal(G.numero(2439.7, 1), '2.439,7');
  assert.equal(G.numero(384400, 0), '384.400');
  assert.equal(G.numero(0.5, 2), '0,50');
});

test('cientifico escribe notación con superíndices', () => {
  assert.equal(G.cientifico(5.972e24), '5,97 × 10²⁴');
  assert.equal(G.cientifico(3.301e-5), '3,30 × 10⁻⁵');
});

test('horas: retrógrado con signo menos, días a partir de dos días', () => {
  assert.equal(G.horas(23.934), '23,9 h');
  assert.equal(G.horas(-17.24), '−17,2 h');
  assert.equal(G.horas(1407.6), '58,65 d');
  assert.equal(G.horas(-5832.5), '−243,02 d');
});

test('gravedad de la Tierra sale cerca de 9,8 m/s²', () => {
  const g = porId('tierra').gravedad_ms2;
  assert.ok(Math.abs(g - 9.82) < 0.05, `g = ${g}`);
});

test('densidad de la Tierra sale cerca de 5.513 kg/m³', () => {
  const d = porId('tierra').densidad_kg_m3;
  assert.ok(Math.abs(d - 5513) < 10, `densidad = ${d}`);
});

test('gravedad de Marte sale cerca de 3,7 m/s²', () => {
  const g = porId('marte').gravedad_ms2;
  assert.ok(Math.abs(g - 3.71) < 0.05, `g = ${g}`);
});

test('los soles reciben radio y masa en km y kg, sin gravedad', () => {
  const sol = porId('sol');
  assert.equal(sol.radio_km, 695700);
  assert.ok(Math.abs(sol.masa_kg - 1.989e30) / 1.989e30 < 1e-9);
  assert.equal(sol.gravedad_ms2, null);
  assert.equal(sol.densidad_kg_m3, null);
});

test('la tabla de planetas trae una fila por planeta, y la de soles por sol', () => {
  const md = G.generarMarkdown(DATOS);
  const encabezados = ['| Planeta | Tipo', '| Luna | Cuerpo padre', '| Estrella | Constelación'];
  const filas = md.split('\n').filter(l => l.startsWith('| ') && !encabezados.some(h => l.startsWith(h)));
  const cuentaPlanetas = DATOS.astros.filter(a => a.categoria === 'planeta').length;
  const cuentaSoles = DATOS.astros.filter(a => a.categoria === 'sol').length;
  const cuentaLunas = DATOS.astros.filter(a => a.categoria === 'luna').length;
  assert.equal(filas.length, cuentaPlanetas + cuentaLunas + cuentaSoles);
  assert.match(md, /\| Tierra \| Planeta rocoso/);
  assert.match(md, /\| Sirio A \| Can Mayor \| — \| A1V/);
  assert.match(md, /\| Aldebarán \| Tauro \| Tauro \| K5III/);
  assert.match(md, /\| Eris \| Planeta enano[^|]*\|[^|]*\|[^|]*\|[^|]*\|[^|]*\|[^|]*\| — \|/, 'la inclinación desconocida de Eris debe salir como —');
});

test('lo committeado (datos/generado/astros.js y caracteristicas.md) está al día con el JSON', () => {
  const js = fs.readFileSync(path.join(RAIZ, 'datos', 'generado', 'astros.js'), 'utf8');
  const md = fs.readFileSync(path.join(RAIZ, 'datos', 'generado', 'caracteristicas.md'), 'utf8');
  assert.equal(js, G.generarJs(DATOS), 'datos/generado/astros.js desactualizado: corre node herramientas/generar.js');
  assert.equal(md, G.generarMarkdown(DATOS), 'datos/generado/caracteristicas.md desactualizado: corre node herramientas/generar.js');
});

function correr(...args) {
  return spawnSync(process.execPath, [path.join(RAIZ, 'herramientas', 'generar.js'), ...args], { encoding: 'utf8' });
}

test('un argumento desconocido falla sin escribir nada (un flag mal escrito no debe pasar por «escribir»)', () => {
  const antesJs = fs.readFileSync(path.join(RAIZ, 'datos', 'generado', 'astros.js'), 'utf8');
  const antesMd = fs.readFileSync(path.join(RAIZ, 'datos', 'generado', 'caracteristicas.md'), 'utf8');
  const r = correr('--comprobr');
  assert.equal(r.status, 2, r.stderr);
  assert.match(r.stderr, /Argumento desconocido: --comprobr/);
  assert.equal(fs.readFileSync(path.join(RAIZ, 'datos', 'generado', 'astros.js'), 'utf8'), antesJs);
  assert.equal(fs.readFileSync(path.join(RAIZ, 'datos', 'generado', 'caracteristicas.md'), 'utf8'), antesMd);
});

test('--comprobar sale con 0 cuando lo generado está al día', () => {
  const r = correr('--comprobar');
  assert.equal(r.status, 0, r.stderr);
  assert.match(r.stdout, /Al día/);
});
