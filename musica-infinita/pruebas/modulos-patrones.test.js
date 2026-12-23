'use strict';

// patrones.js se partió en tres módulos (acordes, bajo y arpegio). Cada uno carga por su
// cuenta y patrones.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const P = require('../js/patrones.js');
const Acordes = require('../js/patrones-acordes.js');
const Ritmo = require('../js/patrones-ritmo.js');
const Bajo = require('../js/patrones-bajo.js');
const Arpegio = require('../js/patrones-arpegio.js');

test('cadaPaso recorre el acorde sin tocar en el pulso donde termina', () => {
  const vistos = [];
  Ritmo.cadaPaso(2, 0.5, (b, i) => vistos.push([b, i]));
  assert.deepEqual(vistos, [[0, 0], [0.5, 1], [1, 2], [1.5, 3]]);
  let golpes = 0;
  Ritmo.cadaPaso(3 + 1e-9, 1, () => golpes++); // el redondeo no agrega una nota de más
  assert.equal(golpes, 3);
});

test('patrones.js re-exporta la función de cada módulo', () => {
  assert.deepEqual(Object.keys(P).sort(), ['patronAcordes', 'patronArpegio', 'patronBajo']);
  assert.equal(P.patronAcordes, Acordes.patronAcordes);
  assert.equal(P.patronBajo, Bajo.patronBajo);
  assert.equal(P.patronArpegio, Arpegio.patronArpegio);
});
