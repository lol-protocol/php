'use strict';

// flac.js se partió en siete módulos (bits, hash, rice, lpc, subtrama, codificador y wav).
// Cada uno carga por su cuenta y flac.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const Flac = require('../js/flac.js');
const Bits = require('../js/flac-bits.js');
const Hash = require('../js/flac-hash.js');
const Rice = require('../js/flac-rice.js');
const Lpc = require('../js/flac-lpc.js');
const Subtrama = require('../js/flac-subtrama.js');
const Codificador = require('../js/flac-codificador.js');
const Wav = require('../js/flac-wav.js');

test('flac.js re-exporta las mismas piezas de cada módulo', () => {
  assert.deepEqual(Object.keys(Flac).sort(), [
    'CodificadorFlac', 'TAM_BLOQUE', 'cabeceraWav', 'codificar', 'crc16', 'crc8', 'md5', 'pcm', 'unir', 'wav',
  ]);
  assert.equal(Flac.unir, Bits.unir);
  assert.equal(Flac.md5, Hash.md5);
  assert.equal(Flac.crc8, Hash.crc8);
  assert.equal(Flac.crc16, Hash.crc16);
  assert.equal(Flac.CodificadorFlac, Codificador.CodificadorFlac);
  assert.equal(Flac.codificar, Codificador.codificar);
  assert.equal(Flac.TAM_BLOQUE, Codificador.TAM_BLOQUE);
  assert.equal(Flac.wav, Wav.wav);
  assert.equal(Flac.cabeceraWav, Wav.cabeceraWav);
  assert.equal(Flac.pcm, Wav.pcm);
});

test('los módulos internos exportan lo que otros módulos necesitan', () => {
  assert.equal(typeof Bits.Bits, 'function');
  for (const k of ['planRice', 'plegarSigno', 'residuo', 'mejorOrden']) assert.equal(typeof Rice[k], 'function', k);
  assert.equal(typeof Lpc.mejorLpc, 'function');
  assert.equal(typeof Lpc.PRECISION_LPC, 'number');
  for (const k of ['escribirSubtrama', 'utf8Numero']) assert.equal(typeof Subtrama[k], 'function', k);
  assert.ok(Subtrama.CODIGO_FRECUENCIA[44100] && Subtrama.CODIGO_BITS[16]);
});
