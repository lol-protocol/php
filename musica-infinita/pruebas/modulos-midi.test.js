'use strict';

// midi.js se partió en cuatro módulos (bytes, pista, lectura y escritura). Cada uno carga por
// su cuenta y midi.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const M = require('../js/midi.js');
const Bytes = require('../js/midi-bytes.js');
const Pista = require('../js/midi-pista.js');
const Lectura = require('../js/midi-lectura.js');
const Escritura = require('../js/midi-escritura.js');

test('midi.js re-exporta lo que definen sus módulos', () => {
  assert.deepEqual(Object.keys(M).sort(), ['TEMPO_POR_OMISION', 'escribir', 'leer']);
  assert.equal(M.leer, Lectura.leer);
  assert.equal(M.escribir, Escritura.escribir);
  assert.equal(M.TEMPO_POR_OMISION, Bytes.TEMPO_POR_OMISION);
});

test('los módulos internos exportan lo que otros necesitan', () => {
  assert.equal(typeof Bytes.Lector, 'function');
  for (const k of ['aBytes', 'texto', 'textoMeta', 'buscarTexto', 'u16', 'u32']) assert.equal(typeof Bytes[k], 'function', k);
  for (const k of ['leerPista', 'crearReloj']) assert.equal(typeof Pista[k], 'function', k);
});
