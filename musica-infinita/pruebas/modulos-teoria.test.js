'use strict';

// teoria.js se partió en dos módulos (escalas y acordes). Cada uno carga por su cuenta y
// teoria.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const T = require('../js/teoria.js');
const Escalas = require('../js/teoria-escalas.js');
const Acordes = require('../js/teoria-acordes.js');

test('teoria.js re-exporta lo mismo que define cada módulo', () => {
  const vistos = new Set();
  for (const modulo of [Escalas, Acordes]) {
    for (const [k, v] of Object.entries(modulo)) {
      if (k in T) {
        assert.equal(T[k], v, k);
        vistos.add(k);
      }
    }
  }
  assert.deepEqual(Object.keys(T).sort(), Array.from(vistos).sort());
});

test('los módulos exportan lo que se espera de ellos', () => {
  for (const k of ['mod', 'escala', 'detectarTonalidad', 'gradoDe', 'notaDeGrado']) assert.equal(typeof Escalas[k], 'function', k);
  for (const k of ['detectarAcorde', 'notasAcorde', 'acordeDiatonico', 'nombreAcorde', 'romano']) assert.equal(typeof Acordes[k], 'function', k);
});
