'use strict';

// sf2.js se partió en seis módulos (generadores, bytes, moduladores, lectura, regiones y
// muestras). Cada uno carga por su cuenta y sf2.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const SF = require('../js/sf2.js');
const Generadores = require('../js/sf2-generadores.js');
const Bytes = require('../js/sf2-bytes.js');
const Moduladores = require('../js/sf2-moduladores.js');
const Lectura = require('../js/sf2-lectura.js');
const Regiones = require('../js/sf2-regiones.js');
const Muestras = require('../js/sf2-muestras.js');

test('sf2.js re-exporta las mismas piezas de cada módulo', () => {
  assert.deepEqual(Object.keys(SF).sort(), [
    'CONTROLES_EN_REPOSO', 'G', 'bufferDecodificado', 'concava', 'convexa', 'datosMuestra', 'decodificar',
    'leer', 'listaPresets', 'precargar', 'regiones', 'valorFuente',
  ]);
  assert.equal(SF.G, Generadores.G);
  assert.equal(SF.leer, Lectura.leer);
  assert.equal(SF.regiones, Regiones.regiones);
  for (const k of ['datosMuestra', 'bufferDecodificado', 'decodificar', 'precargar', 'listaPresets']) assert.equal(SF[k], Muestras[k], k);
  for (const k of ['valorFuente', 'CONTROLES_EN_REPOSO', 'concava', 'convexa']) assert.equal(SF[k], Moduladores[k], k);
});

test('los módulos internos exportan lo que otros necesitan', () => {
  for (const k of ['id4', 'nombre20', 'nombre20Largo', 'interseccion']) assert.equal(typeof Bytes[k], 'function', k);
  assert.equal(typeof Moduladores.mezclarMods, 'function');
  assert.equal(typeof Generadores.porOmision, 'function');
});
