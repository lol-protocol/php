'use strict';

// Lo que comparten las pruebas de JS: el cálculo, el modelo, la referencia de JPL Horizons y dos comparadores.

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const RAIZ = path.join(__dirname, '..', '..');
const E = require('../../js/efemerides.js');
const MODELO = require('../../datos/generado/modelo.js');
const REFERENCIA = JSON.parse(fs.readFileSync(path.join(RAIZ, 'datos', 'estatico', 'referencia-horizons.json'), 'utf8'));

/** La diferencia de dos longitudes en grados, en (-180, 180]. */
function diferencia(a, b) {
  return ((a - b + 540) % 360 + 360) % 360 - 180;
}

function cerca(obtenido, esperado, tolerancia, mensaje) {
  assert.ok(Math.abs(obtenido - esperado) <= tolerancia, `${mensaje || ''} esperado ${esperado} ± ${tolerancia}, obtenido ${obtenido}`);
}

module.exports = { RAIZ, E, MODELO, REFERENCIA, diferencia, cerca };
