'use strict';

// analisis.js se partió en cuatro módulos (notas, pistas, frases y cancion). Cada uno carga
// por su cuenta y analisis.js expone la misma API de siempre.

const test = require('node:test');
const assert = require('node:assert/strict');

const A = require('../js/analisis.js');
const Notas = require('../js/analisis-notas.js');
const Pistas = require('../js/analisis-pistas.js');
const Frases = require('../js/analisis-frases.js');
const Cancion = require('../js/analisis-cancion.js');

test('analisis.js re-exporta lo mismo que define cada módulo', () => {
  assert.deepEqual(Object.keys(A).sort(), [
    'DURACIONES', 'TODAS', 'acordeEn', 'analizar', 'candidatas', 'cuantizarDuracion', 'cuantizarInicio', 'describir', 'extraerAcordes', 'lineaSuperior', 'segmentarFrases',
  ]);
  for (const k of ['DURACIONES', 'cuantizarDuracion', 'cuantizarInicio', 'lineaSuperior']) assert.equal(A[k], Notas[k], k);
  for (const k of ['TODAS', 'candidatas', 'describir']) assert.equal(A[k], Pistas[k], k);
  for (const k of ['acordeEn', 'extraerAcordes', 'segmentarFrases']) assert.equal(A[k], Frases[k], k);
  assert.equal(A.analizar, Cancion.analizar);
});

test('los módulos internos exportan lo que otros necesitan', () => {
  for (const k of ['redondear', 'puntajeMelodia']) assert.equal(typeof Notas[k], 'function', k);
  assert.equal(Notas.CANAL_BATERIA, 9);
  for (const k of ['notasTonales', 'agrupar']) assert.equal(typeof Pistas[k], 'function', k);
  assert.equal(typeof Frases.bajoEn, 'function');
});
