'use strict';

// herramientas/generar.js: que lo generado esté al día y que rechace argumentos desconocidos.

const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { RAIZ } = require('./ayudas.js');

test('generar.js --comprobar: datos/generado/modelo.js y datos/generado/vectores.json están al día con el modelo y con efemerides.js', () => {
  const r = spawnSync(process.execPath, [path.join(RAIZ, 'herramientas', 'generar.js'), '--comprobar'], { encoding: 'utf8' });
  assert.equal(r.status, 0, r.stderr);
});

test('generar.js falla con código 2 ante un argumento que no conoce, sin escribir nada', () => {
  const antes = fs.statSync(path.join(RAIZ, 'datos', 'generado', 'vectores.json')).mtimeMs;
  const r = spawnSync(process.execPath, [path.join(RAIZ, 'herramientas', 'generar.js'), '--comprobr'], { encoding: 'utf8' });
  assert.equal(r.status, 2);
  assert.match(r.stderr, /Argumento desconocido/);
  assert.equal(fs.statSync(path.join(RAIZ, 'datos', 'generado', 'vectores.json')).mtimeMs, antes);
});
