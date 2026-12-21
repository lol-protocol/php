'use strict';

// visual-puro.js se partió en cinco módulos (ajustes, partículas, notas, forma3d y espectro).
// Cada uno carga por su cuenta y visual-puro.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const VP = require('../js/visual-puro.js');
const Ajustes = require('../js/visual-puro-ajustes.js');
const Particulas = require('../js/visual-puro-particulas.js');
const Notas = require('../js/visual-puro-notas.js');
const Forma3d = require('../js/visual-puro-forma3d.js');
const Espectro = require('../js/visual-puro-espectro.js');

const POR_MODULO = [Ajustes, Particulas, Notas, Forma3d, Espectro];

test('visual-puro.js re-exporta lo mismo que cada módulo define', () => {
  const vistos = new Set();
  for (const modulo of POR_MODULO) {
    for (const [k, v] of Object.entries(modulo)) {
      if (k in VP) {
        assert.equal(VP[k], v, k);
        vistos.add(k);
      }
    }
  }
  // todo lo de la API sale de algún módulo
  assert.deepEqual(Object.keys(VP).sort(), Array.from(vistos).sort());
});

test('los módulos exportan lo que otros módulos necesitan', () => {
  assert.equal(typeof Ajustes.acotar, 'function');
  assert.ok(Ajustes.MATIZ_ESTILO && typeof Ajustes.MATIZ_ESTILO === 'object');
});
