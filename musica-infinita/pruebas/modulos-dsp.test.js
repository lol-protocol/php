'use strict';

// dsp.js se partió en cuatro módulos (recetas, síntesis, instrumentos e impulso). Cada uno
// carga por su cuenta y dsp.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const Dsp = require('../js/dsp.js');
const Recetas = require('../js/dsp-recetas.js');
const Sintesis = require('../js/dsp-sintesis.js');
const Instrumentos = require('../js/dsp-instrumentos.js');
const Impulso = require('../js/dsp-impulso.js');

test('dsp.js re-exporta lo mismo que define cada módulo', () => {
  assert.deepEqual(Object.keys(Dsp).sort(), [
    'PRERENDER', 'aditivo', 'biquad', 'frecuencia', 'impulso', 'karplus', 'normalizar', 'receta', 'renderizar', 'renderizarBateria', 'ruido',
  ]);
  for (const k of ['frecuencia', 'receta', 'PRERENDER']) assert.equal(Dsp[k], Recetas[k], k);
  for (const k of ['biquad', 'normalizar', 'ruido', 'aditivo', 'karplus']) assert.equal(Dsp[k], Sintesis[k], k);
  for (const k of ['renderizar', 'renderizarBateria']) assert.equal(Dsp[k], Instrumentos[k], k);
  assert.equal(Dsp.impulso, Impulso.impulso);
});
